  <main id="main-content" class="guessing-game">
    <h1>Word Guess</h1>

    <p id="word" class="word">_____</p>
    <p id="status" class="status" role="status">Press New game to start.</p>

    <form id="guess-form">
	<fieldset>
	  <legend>Make a Guess</legend>
        <label for="guess">Enter a letter</label>
      <input type="text" id="guess" name="guess" maxlength="1"
             autocomplete="off" autocapitalize="off" required>
      <button type="submit">Guess</button>
      <button type="button" id="new-game">New game</button>
	  </fieldset>
    </form>

    <p id="result" class="result" role="status"></p>
  </main>
