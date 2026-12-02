<style>
    .topic-collapsed > .topic-reopen-dock,
    [data-listing-layout].is-listing-collapsed > .listing-reopen {
        border-color: #ff5252;
        box-shadow: inset 0 0 12px rgba(255, 69, 69, 0.6), 0 0 12px 2px rgba(239, 35, 35, 0.55);
    }

    @media (prefers-reduced-motion: no-preference) {
        .topic-collapsed > .topic-reopen-dock,
        [data-listing-layout].is-listing-collapsed > .listing-reopen {
            animation: listing-reopen-glow 3.6s ease-in-out infinite;
        }
    }

    @keyframes listing-reopen-glow {
        0%, 100% {
            box-shadow: inset 0 0 7px rgba(255, 69, 69, 0.35), 0 0 7px 1px rgba(239, 35, 35, 0.35);
        }
        50% {
            box-shadow: inset 0 0 17px rgba(255, 69, 69, 0.9), 0 0 23px 4px rgba(239, 35, 35, 0.85);
        }
    }
</style>
