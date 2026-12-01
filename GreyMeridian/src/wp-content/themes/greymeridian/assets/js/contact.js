const discord = document.querySelector("#discord-contact");

if (discord) {
    discord.addEventListener("click", (event) => {
        if (
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        event.preventDefault();

        let timer;

        function cancelFallback() {
            clearTimeout(timer);

            document.removeEventListener(
                "visibilitychange", handleVisibility
            );

            window.removeEventListener(
                "pagehide", cancelFallback
            );

            window.removeEventListener(
                "blur", cancelFallback
            );
        }

        function handleVisibility() {
            if (document.hidden) {
                cancelFallback();
            }
        }

        document.addEventListener(
            "visibilitychange", handleVisibility
        );

        window.addEventListener(
            "pagehide", cancelFallback
        );

        window.addEventListener(
            "blur", cancelFallback
        );

        timer = setTimeout(() => {
            cancelFallback();

            if (!document.hidden && document.hasFocus()) {
                window.location.assign(discord.href);
            }
        }, 2000);

        try {
            window.location.assign(discord.dataset.appUri);
        } catch {
            cancelFallback();
            window.location.assign(discord.href);
        }
    });
}
