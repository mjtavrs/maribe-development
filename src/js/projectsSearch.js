export function normalizeSearchText(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase()
        .replace(/\s+/g, ' ')
        .trim();
}

export function normalizeSearchInput(value) {
    return String(value ?? '').replace(/\s+/g, ' ').trim();
}

export function filterProjects(projects, state) {
    const filter = state.filter || 'todos';
    const tokens = normalizeSearchText(state.search).split(' ').filter(Boolean);

    return projects.filter(project => {
        if (filter !== 'todos' && project.tipo !== filter) return false;

        const searchableText = normalizeSearchText(`${project.titulo || ''} ${project.cidade || ''}`);
        return tokens.every(token => searchableText.includes(token));
    });
}

function getEditDistance(source, target) {
    const rows = source.length + 1;
    const columns = target.length + 1;
    const matrix = Array.from({ length: rows }, () => Array(columns).fill(0));

    for (let row = 0; row < rows; row += 1) matrix[row][0] = row;
    for (let column = 0; column < columns; column += 1) matrix[0][column] = column;

    for (let row = 1; row < rows; row += 1) {
        for (let column = 1; column < columns; column += 1) {
            const substitutionCost = source[row - 1] === target[column - 1] ? 0 : 1;
            matrix[row][column] = Math.min(
                matrix[row - 1][column] + 1,
                matrix[row][column - 1] + 1,
                matrix[row - 1][column - 1] + substitutionCost
            );
        }
    }

    return matrix[rows - 1][columns - 1];
}

function getCandidateWords(projects, filter) {
    const words = new Set();

    projects.forEach(project => {
        if (filter !== 'todos' && project.tipo !== filter) return;

        normalizeSearchText(`${project.titulo || ''} ${project.cidade || ''}`)
            .split(' ')
            .filter(word => word.length >= 3)
            .forEach(word => words.add(word));
    });

    return Array.from(words);
}

function findClosestWord(word, candidates) {
    if (word.length < 3 || candidates.includes(word)) return word;

    const maximumDistance = word.length <= 5 ? 1 : 2;
    let closest = word;
    let closestDistance = maximumDistance + 1;

    candidates.forEach(candidate => {
        if (Math.abs(candidate.length - word.length) > maximumDistance) return;

        const distance = getEditDistance(word, candidate);
        if (distance < closestDistance) {
            closest = candidate;
            closestDistance = distance;
        }
    });

    return closestDistance <= maximumDistance ? closest : word;
}

export function findSearchSuggestion(projects, state) {
    const normalizedSearch = normalizeSearchText(state.search);
    if (!normalizedSearch || filterProjects(projects, state).length > 0) return null;

    const candidates = getCandidateWords(projects, state.filter || 'todos');
    const correctedTokens = normalizedSearch
        .split(' ')
        .map(word => findClosestWord(word, candidates));
    const suggestion = correctedTokens.join(' ');

    if (suggestion === normalizedSearch) return null;

    return filterProjects(projects, { ...state, search: suggestion }).length > 0
        ? suggestion
        : null;
}
