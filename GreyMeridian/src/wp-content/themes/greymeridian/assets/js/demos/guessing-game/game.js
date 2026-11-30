export const STARTING_LIVES = 6;

export function normalizeGuess(input) {
    const guess = input.trim().toLowerCase();
    return /^[a-z]$/.test(guess) ? guess : "";
}

export function alreadyGuessed(letter, guessedLetters) {
    return guessedLetters.toLowerCase().includes(letter.toLowerCase());
}

export function isCorrect(letter, word) {
    return word.toLowerCase().includes(letter);
}

export function livesAfterGuess(lives, correct) {
    return correct ? lives : Math.max(0, lives - 1);
}

export function scoreFor(word, lives = STARTING_LIVES) {
    return word.length * 10 + lives * 5;
}

export function statusMessage(word, guessedLetters, lives) {
    if (lives <= 0)
        return `Out of lives. The word was "${word}".`;

    const lifeText = lives === 1 ? "life" : "lives";

    if (hasWon(word, guessedLetters))
        return `You got it! "${word}" with ${lives} ${lifeText} left.`;

    const guessedText = guessedLetters || "nothing yet";

    return `${lives} ${lifeText} left. Guessed: ${guessedText}`;
}

export function gradeFor(score) {
    if (score >= 90) return "A";
    if (score >= 80) return "B";
    if (score >= 70) return "C";
    if (score >= 60) return "D";
    return "F";
}

export function revealWord(word, guessedLetters) {
    return word.toLowerCase().replace(/[a-z]/g, letter =>
        guessedLetters.includes(letter) ? letter : "_"
    );
}

export function hasWon(word, guessedLetters) {
    return !revealWord(word, guessedLetters).includes("_");
}
