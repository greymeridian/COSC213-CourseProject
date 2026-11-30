import {
    STARTING_LIVES,
    normalizeGuess,
    alreadyGuessed,
    isCorrect,
    livesAfterGuess,
    scoreFor,
    statusMessage,
    gradeFor,
    revealWord,
    hasWon
} from "./game.js";

const WORDS = [
    "otter",
    "kelowna",
    "gravel",
    "summit",
    "trestle",
    "canyon"
];

const elements = {
    word: document.querySelector("#word"),
    status: document.querySelector("#status"),
    result: document.querySelector("#result"),
    guess: document.querySelector("#guess"),
    form: document.querySelector("#guess-form"),
    newGame: document.querySelector("#new-game")
};

let word = "";
let guessedLetters = "";
let lives = STARTING_LIVES;
let over = false;

function pickWord() {
    return WORDS[Math.floor(Math.random() * WORDS.length)];
}

function render() {
    elements.word.textContent = revealWord(word, guessedLetters);
    elements.status.textContent = statusMessage(word, guessedLetters, lives);

    if (!over) {
        elements.result.textContent = "";
        return;
    }

    if (hasWon(word, guessedLetters)) {
        const score = scoreFor(word, lives);
        elements.result.textContent = `Score ${score} — grade ${gradeFor(score)}.`;
    } else {
        elements.result.textContent = "Better luck next time.";
    }
}

function newGame() {
    word = pickWord();
    guessedLetters = "";
    lives = STARTING_LIVES;
    over = false;
    elements.guess.value = "";
    render();
}

function submitGuess(raw) {
    if (over) return;

    const letter = normalizeGuess(raw);

    if (!letter) {
        elements.result.textContent = "Enter a single letter.";
        return;
    }

    if (alreadyGuessed(letter, guessedLetters)) {
        elements.result.textContent = `You already tried "${letter}".`;
        return;
    }

    const correct = isCorrect(letter, word);

    guessedLetters += letter;
    lives = livesAfterGuess(lives, correct);
    over = lives <= 0 || hasWon(word, guessedLetters);

    render();
}

elements.form.addEventListener("submit", event => {
    event.preventDefault();
    submitGuess(elements.guess.value);
    elements.guess.value = "";
    elements.guess.focus();
});

elements.newGame.addEventListener("click", newGame);

newGame();
