  <main>
    <h1>Word Guess</h1>

    <p id="word" class="word">_____</p>
    <p id="status" class="status">Press New game to start.</p>

    <form id="guess-form">
	<fieldset>
	  <legend>Make a Guess</legend>
      <input type="text" id="guess" name="guess" maxlength="1"
             autocomplete="off" autocapitalize="off" placeholder="Enter a letter" required>
      <button type="submit">Guess</button>
      <button type="button" id="new-game">New game</button>
	  </fieldset>
    </form>

    <p id="result" class="result"></p>
  </main>
