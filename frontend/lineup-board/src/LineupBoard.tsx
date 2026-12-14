import { useMemo, useState } from 'react';
import { pitchRows, positionGroup } from './formations';

export type Player = { id: number; name: string; position: string | null; number: number | null };
export type Team = { id: number; name: string; squad: Player[] };
export type Existing = { team_id: number; formation: string; player_ids: number[] } | null;

export type BoardConfig = {
    board: {
        open: boolean;
        teams: Team[];
        formations: string[];
        starters: number;
        existing: Existing;
        saveUrl: string;
    };
    labels: Record<string, string>;
    csrf: string;
    authenticated: boolean;
};

const shortPositionKeys = ['goalkeeper', 'defender', 'midfielder', 'attacker'] as const;

export function LineupBoard({ config }: { config: BoardConfig }) {
    const { board, labels, csrf, authenticated } = config;
    const firstTeamId = board.existing?.team_id ?? board.teams[0]?.id;

    const [teamId, setTeamId] = useState<number | undefined>(firstTeamId);
    const [formation, setFormation] = useState(board.existing?.formation ?? board.formations[0]);
    const [picked, setPicked] = useState<number[]>(
        board.existing && board.existing.team_id === firstTeamId ? board.existing.player_ids : [],
    );
    const [query, setQuery] = useState('');

    const team = board.teams.find((candidate) => candidate.id === teamId) ?? board.teams[0];
    const squad = team?.squad ?? [];

    const pickedPlayers = useMemo(
        () => picked
            .map((id) => squad.find((player) => player.id === id))
            .filter((player): player is Player => Boolean(player)),
        [picked, squad],
    );

    const visiblePlayers = squad.filter((player) =>
        player.name.toLowerCase().includes(query.trim().toLowerCase()),
    );

    const complete = picked.length === board.starters;
    const rows = pitchRows(pickedPlayers, formation);

    if (!board.open) {
        return <p className="lb-note">{labels.closed}</p>;
    }

    if (!authenticated) {
        return <p className="lb-note">{labels.signIn}</p>;
    }

    if (squad.length === 0) {
        return <p className="lb-note">{labels.squadUnavailable}</p>;
    }

    const switchTeam = (id: number) => {
        setTeamId(id);
        setPicked(board.existing && board.existing.team_id === id ? board.existing.player_ids : []);
    };

    const togglePlayer = (id: number) => {
        setPicked((current) => {
            if (current.includes(id)) {
                return current.filter((value) => value !== id);
            }

            return current.length >= board.starters ? current : [...current, id];
        });
    };

    const positionLabel = (position: string | null): string => {
        const group = positionGroup(position);

        return group < shortPositionKeys.length ? labels[shortPositionKeys[group]] : '';
    };

    return (
        <div className="lb-root">
            <p className="lb-note">{labels.intro}</p>

            <div className="lb-toolbar">
                <div className="lb-tabs" role="tablist">
                    {board.teams.map((candidate) => (
                        <button
                            key={candidate.id}
                            type="button"
                            role="tab"
                            aria-selected={candidate.id === team?.id}
                            className={candidate.id === team?.id ? 'lb-tab lb-tab-active' : 'lb-tab'}
                            onClick={() => switchTeam(candidate.id)}
                        >
                            {candidate.name}
                        </button>
                    ))}
                </div>

                <label className="lb-field">
                    <span>{labels.formation}</span>
                    <select value={formation} onChange={(event) => setFormation(event.target.value)}>
                        {board.formations.map((option) => (
                            <option key={option} value={option}>{option}</option>
                        ))}
                    </select>
                </label>
            </div>

            <div className="lb-pitch" aria-label={labels.title}>
                {rows.map((row, rowIndex) => (
                    <div className="lb-row" key={rowIndex}>
                        {row.map((player) => (
                            <button
                                type="button"
                                key={player.id}
                                className="lb-token"
                                onClick={() => togglePlayer(player.id)}
                                title={player.name}
                            >
                                <span className="lb-shirt">{player.number ?? ''}</span>
                                <span className="lb-token-name">{player.name.split(' ').slice(-1)[0]}</span>
                            </button>
                        ))}
                    </div>
                ))}
            </div>

            <div className="lb-counter">
                <strong>{picked.length}/{board.starters}</strong> {labels.selected}
                <button type="button" className="lb-link" onClick={() => setPicked([])} disabled={picked.length === 0}>
                    {labels.clear}
                </button>
            </div>

            <input
                className="lb-search"
                type="search"
                value={query}
                placeholder={labels.search}
                onChange={(event) => setQuery(event.target.value)}
            />

            <ul className="lb-squad">
                {visiblePlayers.map((player) => {
                    const isPicked = picked.includes(player.id);
                    const disabled = !isPicked && picked.length >= board.starters;

                    return (
                        <li key={player.id}>
                            <button
                                type="button"
                                className={isPicked ? 'lb-player lb-player-picked' : 'lb-player'}
                                onClick={() => togglePlayer(player.id)}
                                disabled={disabled}
                            >
                                <span className="lb-player-number">{player.number ?? '-'}</span>
                                <span className="lb-player-name">{player.name}</span>
                                <span className="lb-player-position">{positionLabel(player.position)}</span>
                            </button>
                        </li>
                    );
                })}
            </ul>

            <form method="POST" action={board.saveUrl} className="lb-form">
                <input type="hidden" name="_token" value={csrf} />
                <input type="hidden" name="team_id" value={team?.id} />
                <input type="hidden" name="formation" value={formation} />
                {picked.map((id) => (
                    <input key={id} type="hidden" name="players[]" value={id} />
                ))}
                <button type="submit" className="lb-save" disabled={!complete}>
                    {labels.save}
                </button>
            </form>
        </div>
    );
}
