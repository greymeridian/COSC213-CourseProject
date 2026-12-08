"use strict";

const historyData = JSON.parse(
    document.getElementById("history-data").textContent
);

function createHistoryChart(canvasId, selectId, detailId, isPrice) {
    const canvas = document.getElementById(canvasId);
    const selector = document.getElementById(selectId);
    const detail = document.getElementById(detailId);
    const context = canvas.getContext("2d");

    let points = [];
    let selected = null;

    function formatValue(value) {
        if (isPrice) {
            const copper = Math.round(value);
            const gold = Math.floor(copper / 10000);
            const silver = Math.floor((copper % 10000) / 100);
            const remainder = copper % 100;

            return gold.toLocaleString() + "g "
                + silver + "s "
                + remainder + "c";
        }

        return value.toLocaleString();
    }

    function draw() {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const ratio = window.devicePixelRatio || 1;

        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);

        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, width, height);

        const metric = selector.value;

        const values = historyData
            .map(entry => entry[metric])
            .filter(value => Number.isFinite(value));

        points = [];

        context.font = "12px system-ui";
        context.fillStyle = "#aaaaaa";

        if (values.length === 0) {
            context.fillText(
                "No data available for this statistic.",
                15,
                25
            );

            return;
        }

        const padding = {
            left: 140,
            right: 20,
            top: 20,
            bottom: 40
        };

        const plotWidth = Math.max(
            1,
            width - padding.left - padding.right
        );

        const plotHeight = Math.max(
            1,
            height - padding.top - padding.bottom
        );

        const minimum = Math.min(0, ...values);
        const maximum = Math.max(...values);

        const range = maximum - minimum || 1;

        const timestamps = historyData.map(entry =>
            Date.parse(entry.timestamp.replace(" ", "T") + "Z")
        );

        const firstTime = timestamps[0];
        const lastTime = timestamps[timestamps.length - 1];

        const timeRange = lastTime - firstTime;

        context.textAlign = "right";

        for (let index = 0; index <= 4; index++) {
            const value = minimum + range * index / 4;

            const y = padding.top
                + plotHeight
                - plotHeight * index / 4;

            context.strokeStyle = "#444444";

            context.beginPath();
            context.moveTo(padding.left, y);
            context.lineTo(padding.left + plotWidth, y);
            context.stroke();

            context.fillStyle = "#aaaaaa";

            context.fillText(
                formatValue(value),
                padding.left - 8,
                y + 4
            );
        }

        context.strokeStyle = "#d4b36a";
        context.lineWidth = 2;

        context.beginPath();

        let connected = false;
        let previousY = null;

        historyData.forEach((entry, index) => {
            const value = entry[metric];

            const x = padding.left + (
                timeRange === 0
                    ? plotWidth / 2
                    : (timestamps[index] - firstTime)
                        / timeRange * plotWidth
            );

            if (Number.isFinite(value) === false) {
                if (connected) {
                    context.lineTo(x, previousY);
                }

                connected = false;
                previousY = null;
                return;
            }

            const y = padding.top
                + plotHeight
                - (value - minimum) / range * plotHeight;

            if (connected) {
                context.lineTo(x, previousY);
                context.lineTo(x, y);
            } else {
                context.moveTo(x, y);
            }

            connected = true;
            previousY = y;

            points.push({
                x,
                y,
                value,
                timestamp: entry.timestamp,
                index
            });
        });

        context.stroke();

        points.forEach(point => {
            context.beginPath();

            context.arc(
                point.x,
                point.y,
                selected === point.index ? 6 : 3,
                0,
                Math.PI * 2
            );

            context.fillStyle = selected === point.index
                ? "#ffffff"
                : "#d4b36a";

            context.fill();
        });

        context.fillStyle = "#aaaaaa";
        context.textAlign = "left";

        context.fillText(
            historyData[0].timestamp.slice(0, 16),
            padding.left,
            height - 12
        );

        if (historyData.length > 1 && width > 400) {
            context.textAlign = "right";

            context.fillText(
                historyData[historyData.length - 1]
                    .timestamp.slice(0, 16),
                width - padding.right,
                height - 12
            );
        }
    }

    function inspectPoint(event) {
        if (points.length === 0) {
            return;
        }

        const bounds = canvas.getBoundingClientRect();
        const x = event.clientX - bounds.left;

        const point = points.reduce((nearest, candidate) =>
            Math.abs(candidate.x - x) < Math.abs(nearest.x - x)
                ? candidate
                : nearest
        );

        selected = point.index;

        detail.textContent =
            point.timestamp + " UTC — " + formatValue(point.value);

        draw();
    }

    selector.addEventListener("change", () => {
        selected = null;

        detail.textContent =
            "Select a data point to inspect its value.";

        draw();
    });

    canvas.addEventListener("pointermove", inspectPoint);
    canvas.addEventListener("click", inspectPoint);

    const observer = new ResizeObserver(draw);

    observer.observe(canvas);

    draw();
}

createHistoryChart(
    "price-chart",
    "price-metric",
    "price-chart-detail",
    true
);

createHistoryChart(
    "supply-chart",
    "supply-metric",
    "supply-chart-detail",
    false
);
