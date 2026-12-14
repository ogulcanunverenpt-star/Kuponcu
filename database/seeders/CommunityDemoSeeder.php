<?php

namespace Database\Seeders;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\BlogReaction;
use App\Models\Coupon;
use App\Models\Fixture;
use App\Models\LineupPrediction;
use App\Models\LineupPredictionComment;
use App\Models\Prediction;
use App\Models\PredictionMarket;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Dummy community content for presentation: members, blog posts with comments and
 * reactions, reviews, settled manual coupons for the Elo table, an AI coupon of the
 * day and first-11 predictions. Runs only with FOOTBALL_DEMO_SEED. Safe to rerun.
 */
class CommunityDemoSeeder extends Seeder
{
    /** @var list<array{name: string, username: string, email: string}> */
    private array $members = [
        ['name' => 'Emre Yılmaz', 'username' => 'emre', 'email' => 'emre@kuponcu.test'],
        ['name' => 'Selin Kaya', 'username' => 'selin', 'email' => 'selin@kuponcu.test'],
        ['name' => 'Mert Demir', 'username' => 'mert', 'email' => 'mert@kuponcu.test'],
        ['name' => 'Zeynep Arslan', 'username' => 'zeynep', 'email' => 'zeynep@kuponcu.test'],
        ['name' => 'Can Öztürk', 'username' => 'can', 'email' => 'can@kuponcu.test'],
    ];

    public function run(): void
    {
        $members = $this->seedMembers();

        $this->seedBlog($members);
        $this->seedReviews($members);
        $this->seedManualCoupons($members);
        $this->seedFixturePicks($members);

        $predictions = Prediction::query()
            ->with('fixture.homeTeam', 'fixture.awayTeam')
            ->whereHas('fixture')
            ->whereNotNull('probability')
            ->orderByDesc('probability')
            ->limit(12)
            ->get();

        $this->seedAiCouponOfTheDay($predictions);
        $this->seedLineupPredictions($members);
    }

    /**
     * @return Collection<int, User>
     */
    private function seedMembers(): Collection
    {
        $memberRole = Role::where('slug', Role::USER)->first();

        return collect($this->members)->map(fn (array $member): User => User::firstOrCreate(
            ['email' => $member['email']],
            [
                'name' => $member['name'],
                'username' => $member['username'],
                'password' => 'Demo@12345',
                'role_id' => $memberRole?->id,
                'timezone' => 'Europe/Istanbul',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        ));
    }

    /**
     * @param  Collection<int, User>  $members
     */
    private function seedBlog(Collection $members): void
    {
        $posts = [
            ['title' => 'Bu hafta hangi maçlara dikkat etmeliyiz?', 'excerpt' => 'Lig haftasının öne çıkan karşılaşmaları ve kupon için notlarımız.', 'body' => "Bu hafta birkaç büyük karşılaşma var.\n\nKuponda risk dengesini korumak için en güçlü tahminleri ayrı tutmanızı öneriyoruz."],
            ['title' => 'AI kuponları nasıl okunmalı?', 'excerpt' => 'Olasılık, oran ve başarı yüzdesini birlikte değerlendirin.', 'body' => "AI kuponunda her ayağın olasılığı ayrı ayrı hesaplanır.\n\nTek bir yüksek oran yerine dengeli ayaklar daha tutarlı sonuç verir."],
            ['title' => 'İlk 11 tahmini nasıl yapılır?', 'excerpt' => 'Kadro seçimi, formasyon ve Elo ödülleri hakkında kısa bir rehber.', 'body' => "Maç başlamadan önce kadrodan 11 oyuncu seçin.\n\nDoğru her ilk 11 oyuncusu için 4 Elo, 11/11 tahmin için ayrıca 20 Elo kazanırsınız."],
        ];

        foreach ($posts as $index => $post) {
            $blogPost = BlogPost::firstOrCreate(
                ['slug' => Str::slug($post['title'])],
                [
                    'user_id' => $members[$index % $members->count()]->id,
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'body' => $post['body'],
                    'status' => 'published',
                    'published_at' => now()->subDays($index + 1),
                ],
            );

            if ($blogPost->comments()->exists()) {
                continue;
            }

            $members->take(3)->values()->each(function (User $member, int $commentIndex) use ($blogPost): void {
                BlogComment::create([
                    'blog_post_id' => $blogPost->id,
                    'user_id' => $member->id,
                    'body' => ['Harika bir yazı, teşekkürler.', 'Kupon stratejisi için faydalı.', 'Bir sonraki haftayı da bekliyorum.'][$commentIndex],
                ]);
            });

            $members->each(function (User $member, int $reactionIndex) use ($blogPost): void {
                BlogReaction::firstOrCreate(
                    ['blog_post_id' => $blogPost->id, 'user_id' => $member->id],
                    ['type' => $reactionIndex % 4 === 3 ? BlogReaction::DISLIKE : BlogReaction::LIKE],
                );
            });
        }
    }

    /**
     * @param  Collection<int, User>  $members
     */
    private function seedReviews(Collection $members): void
    {
        $texts = [
            'Kuponcu ile tahminlerimi düzenli takip edebiliyorum.',
            'AI kuponlarının açıklamaları net ve anlaşılır.',
            'Elo sıralaması rekabeti artırıyor.',
            'Maç öncesi analizler çok işime yarıyor.',
            'Türkçe arayüz ve hızlı kupon oluşturma harika.',
        ];

        $members->each(function (User $member, int $index) use ($texts): void {
            Review::firstOrCreate(
                ['user_id' => $member->id],
                ['rating' => 5 - ($index % 2), 'body' => $texts[$index]],
            );
        });
    }

    /**
     * Settled manual coupons give members enough history to appear on the Elo table.
     *
     * @param  Collection<int, User>  $members
     */
    private function seedManualCoupons(Collection $members): void
    {
        $members->each(function (User $member, int $memberIndex): void {
            if (Coupon::where('user_id', $member->id)->where('title', 'like', 'Demo:%')->exists()) {
                return;
            }

            foreach (range(1, 5) as $round) {
                $won = ($memberIndex + $round) % 3 !== 0;

                Coupon::create([
                    'user_id' => $member->id,
                    'type' => CouponType::Manual,
                    'status' => CouponStatus::Approved,
                    'title' => 'Demo: '.$member->username.' kuponu '.$round,
                    'total_odds' => round(2.5 + $round * 0.7, 2),
                    'stake' => 50,
                    'result' => $won ? PredictionStatus::Won : PredictionStatus::Lost,
                    'approved_at' => now()->subDays(10 - $round),
                    'settled_at' => now()->subDays(9 - $round),
                ]);
            }
        });
    }

    /**
     * Approved member picks on upcoming matches, so the prediction desk shows a weighted consensus.
     *
     * @param  Collection<int, User>  $members
     */
    private function seedFixturePicks(Collection $members): void
    {
        $market = PredictionMarket::query()->where('code', 'match_result')->firstOrFail();

        $fixtures = Fixture::query()
            ->demo()
            ->with('homeTeam', 'awayTeam')
            ->openForPredictions()
            ->orderBy('kickoff_at')
            ->limit(12)
            ->get();

        $fixtures->each(function (Fixture $fixture, int $fixtureIndex) use ($members, $market): void {
            $outcomes = collect([
                ['home', 'Home Win', 42.0 + $fixtureIndex % 5],
                ['draw', 'Draw', 28.0 - $fixtureIndex % 3],
                ['away', 'Away Win', 30.0 - $fixtureIndex % 4],
            ])->map(fn (array $outcome): Prediction => Prediction::firstOrCreate(
                [
                    'fixture_id' => $fixture->id,
                    'prediction_market_id' => $market->id,
                    'outcome_code' => $outcome[0],
                ],
                [
                    'model_version' => 'demo-seed',
                    'outcome_label' => $outcome[1],
                    'probability' => $outcome[2],
                    'confidence' => 'medium',
                    'explanation' => 'Demo tahmini: Elo ve form verisine dayalı örnek olasılık.',
                    'is_recommended' => true,
                    'generated_at' => now(),
                ],
            ))->sortByDesc('probability')->values();

            $members->each(function (User $member, int $memberIndex) use ($fixture, $outcomes, $fixtureIndex): void {
                $prediction = $outcomes[($memberIndex + $fixtureIndex) % $outcomes->count()];

                $coupon = Coupon::firstOrCreate(
                    ['user_id' => $member->id, 'title' => 'Demo: '.$member->username.' '.$fixture->id.' tahmini'],
                    [
                        'type' => CouponType::Manual,
                        'status' => CouponStatus::Approved,
                        'total_odds' => round(1.6 + $memberIndex * 0.15, 2),
                        'stake' => 50,
                        'approved_at' => now(),
                    ],
                );

                if (! $coupon->wasRecentlyCreated) {
                    return;
                }

                $coupon->items()->create([
                    'prediction_id' => $prediction->id,
                    'position' => 1,
                    'match_label' => $fixture->homeTeam?->name.' vs '.$fixture->awayTeam?->name,
                    'selection' => $prediction->outcome_label,
                    'status' => PredictionStatus::Pending,
                ]);
            });
        });
    }

    /**
     * @param  Collection<int, Prediction>  $predictions
     */
    private function seedAiCouponOfTheDay(Collection $predictions): void
    {
        if ($predictions->count() < 3 || Coupon::where('type', CouponType::Ai)->whereDate('approved_at', today())->exists()) {
            return;
        }

        $coupon = Coupon::create([
            'type' => CouponType::Ai,
            'status' => CouponStatus::Approved,
            'title' => 'AI coupon '.now()->format('d M Y H:i'),
            'approved_at' => now(),
        ]);

        $predictions->take(3)->values()->each(function (Prediction $prediction, int $index) use ($coupon): void {
            $coupon->items()->create([
                'prediction_id' => $prediction->id,
                'position' => $index + 1,
                'match_label' => $prediction->fixture->homeTeam?->name.' vs '.$prediction->fixture->awayTeam?->name,
                'selection' => $prediction->outcome_label,
                'status' => PredictionStatus::Pending,
            ]);
        });
    }

    /**
     * Two finished fixtures carry settled lineups with varied scores; one upcoming fixture stays open.
     *
     * @param  Collection<int, User>  $members
     */
    private function seedLineupPredictions(Collection $members): void
    {
        $finished = Fixture::query()->where('kickoff_at', '<', now())->latest('kickoff_at')->limit(2)->get();
        $upcoming = Fixture::query()->where('kickoff_at', '>', now())->orderBy('kickoff_at')->first();

        $finished->each(function (Fixture $fixture) use ($members): void {
            $members->each(function (User $member, int $memberIndex) use ($fixture): void {
                $this->createLineupPrediction($member, $fixture, fake()->numberBetween(3, 11), $memberIndex);
            });
        });

        if ($upcoming) {
            $members->take(3)->values()->each(function (User $member, int $memberIndex) use ($upcoming): void {
                $this->createLineupPrediction($member, $upcoming, null, $memberIndex);
            });
        }
    }

    private function createLineupPrediction(User $member, Fixture $fixture, ?int $correct, int $memberIndex): void
    {
        if (LineupPrediction::where('user_id', $member->id)->where('fixture_id', $fixture->id)->exists()) {
            return;
        }

        $factory = LineupPrediction::factory();
        $lineup = ($correct === null ? $factory : $factory->settled($correct))->create([
            'user_id' => $member->id,
            'fixture_id' => $fixture->id,
            'team_id' => $fixture->home_team_id,
        ]);

        LineupPredictionComment::factory()->create([
            'lineup_prediction_id' => $lineup->id,
            'user_id' => $member->id,
            'body' => $memberIndex % 2 === 0 ? 'Bence kadro tahmini tutar.' : 'Rotasyon olabilir, bekleyip göreceğiz.',
        ]);
    }
}
