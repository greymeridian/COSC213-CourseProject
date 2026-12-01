    <main id="main-content" class="trail-explorer">
        <h1>Okanagan Trail Explorer</h1>

        <ul class="trail-overview">
            <li><strong id="total-trails"></strong> total trails</li>
            <li><strong id="open-trails"></strong> open trails</li>
            <li><strong id="open-distance"></strong> of open trails</li>
        </ul>

        <div class="trail-workspace">
            <fieldset>
                <legend>Browse trails</legend>

                <div class="trail-filters">
                    <div>
                        <label for="trail-search">Search by name</label>
                        <input type="text" id="trail-search">
                    </div>

                    <div>
                        <label for="trail-rating">Difficulty</label>
                        <select id="trail-rating">
                            <option value="">All ratings</option>
                            <option value="easy">Easy</option>
                            <option value="moderate">Moderate</option>
                            <option value="hard">Hard</option>
                        </select>
                    </div>

                    <div>
                        <label for="trail-sort">Sort by</label>
                        <select id="trail-sort">
                            <option value="original">Original order</option>
                            <option value="distance">Shortest first</option>
                        </select>
                    </div>
                </div>

                <label class="trail-availability">
                    <input type="checkbox" id="open-only"> Open only
                </label>

                <div class="trail-results-info">
                    <p id="result-count" role="status"></p>
                    <p>Steepest match: <strong id="steepest-trail"></strong></p>
                </div>
                <button type="button" id="add-all-trails">Add all trails</button>
                <p id="add-all-status" role="status"></p>
                <ul id="trail-results" role="list"></ul>
            </fieldset>

            <fieldset>
                <legend>My Trail List</legend>
                <p>Add a trail from the catalog or enter your own.</p>

                <form id="add-trail-form">
                    <label for="saved-trail-name">Trail name</label>
                    <input type="text" id="saved-trail-name" required>

                    <label for="saved-trail-distance">Distance (km)</label>
                    <input type="number" id="saved-trail-distance" step="any" required>

                    <button type="submit">Add custom trail</button>
                </form>

                <p id="tracker-error" role="alert"></p>
                <p id="tracker-summary" role="status"></p>
                <ul id="saved-trails" role="list"></ul>
                <button type="button" id="clear-saved-trails">Clear saved trails</button>
            </fieldset>
        </div>
    </main>
