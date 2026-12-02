
(function () {

    "use strict";

    const page = window.location.pathname
        .split("/")
        .pop();

    const pageSources = {
        "search.php": "normal",
        "ai_search.php": "ai",
        "visual_search.php": "visual",
        "recommendations.php": "recommendation"
    };

    const source = pageSources[page];

    if (!source) {
        return;
    }


    // Extract inventory ID from recommendation link
    function getInventoryId(link) {

        try {

            const url = new URL(
                link.href,
                window.location.href
            );

            if (
                url.origin !== window.location.origin ||
                !url.pathname.endsWith(
                    "/recommendations.php"
                )
            ) {
                return null;
            }

            const id = Number(
                url.searchParams.get("id")
            );

            return Number.isSafeInteger(id)
                && id > 0
                ? id
                : null;

        } catch (error) {

            return null;
        }
    }


    // Send interaction to PHP tracking API
    function sendEvent(inventoryId, eventType) {

        if (
            !Number.isSafeInteger(inventoryId) ||
            inventoryId < 1
        ) {
            return;
        }

        const token = document.querySelector(
            'meta[name="analytics-csrf"]'
        );

        const endpoint = document.querySelector(
            'meta[name="analytics-endpoint"]'
        );

        if (!token || !endpoint) {
            return;
        }

        const data = new FormData();

        data.append(
            "inventory_id",
            String(inventoryId)
        );

        data.append(
            "event_type",
            eventType
        );

        data.append(
            "source",
            source
        );

        data.append(
            "csrf_token",
            token.content
        );


        // Send without interrupting navigation
        try {

            if (
                typeof navigator.sendBeacon
                === "function"
            ) {

                if (
                    navigator.sendBeacon(
                        endpoint.content,
                        data
                    )
                ) {
                    return;
                }
            }

        } catch (error) {

            // Continue using fetch fallback
        }


        fetch(endpoint.content, {

            method: "POST",

            body: data,

            credentials: "same-origin",

            keepalive: true

        }).catch(function () {

            // Analytics failure should not
            // interrupt customer navigation.

        });
    }


    // Detect customer clicks
    document.addEventListener(
        "click",
        function (event) {

            if (
                !event.isTrusted ||
                !(event.target instanceof Element)
            ) {
                return;
            }

            const link = event.target.closest("a");

            if (!link) {
                return;
            }


            // Track recommendation clicks
            if (
                link.matches(
                    ".find-similar-btn, " +
                    ".recommendation-more-btn"
                )
            ) {

                const inventoryId =
                    getInventoryId(link);

                if (inventoryId) {

                    sendEvent(
                        inventoryId,
                        "recommendation_click"
                    );
                }

                return;
            }


            // Track directions clicks
            if (
                link.matches(".product-map-link")
            ) {

                const card = link.closest(
                    ".product-card"
                );

                if (card) {

                    const recommendationLink =
                        card.querySelector(
                            ".find-similar-btn, " +
                            ".recommendation-more-btn"
                        );

                    if (recommendationLink) {

                        const inventoryId =
                            getInventoryId(
                                recommendationLink
                            );

                        if (inventoryId) {

                            sendEvent(
                                inventoryId,
                                "directions_click"
                            );
                        }
                    }

                    return;
                }


                // Track selected product directions
                // on recommendations page
                if (
                    source === "recommendation" &&
                    link.closest(
                        ".recommendation-source"
                    )
                ) {

                    const inventoryId = Number(
                        new URLSearchParams(
                            window.location.search
                        ).get("id")
                    );

                    sendEvent(
                        inventoryId,
                        "directions_click"
                    );
                }
            }
        }
    );

})();
