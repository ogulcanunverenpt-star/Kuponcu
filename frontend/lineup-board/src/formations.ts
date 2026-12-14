/**
 * Formation strings such as "4-3-3" describe the outfield lines. The goalkeeper is always one extra line.
 */
export function formationLines(formation: string): number[] {
    return formation.split('-').map((count) => Number(count));
}

export function positionGroup(position: string | null): number {
    switch (position) {
        case 'Goalkeeper':
            return 0;
        case 'Defender':
            return 1;
        case 'Midfielder':
            return 2;
        case 'Attacker':
            return 3;
        default:
            return 4;
    }
}

/**
 * Splits the picked players into pitch rows, goalkeeper first, ordered by position group.
 * Rows follow the formation's line sizes; any mismatch only changes how players are drawn.
 */
export function pitchRows<T extends { position: string | null }>(players: T[], formation: string): T[][] {
    const ordered = [...players].sort((a, b) => positionGroup(a.position) - positionGroup(b.position));
    const sizes = [1, ...formationLines(formation)];
    const rows: T[][] = [];
    let index = 0;

    for (const size of sizes) {
        rows.push(ordered.slice(index, index + size));
        index += size;
    }

    return rows;
}
