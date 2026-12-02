<style>
    .listing-hide {
        display: inline-flex;
        flex-shrink: 0;
        align-items: center;
        gap: 3px;
        height: 20px;
        padding: 2px 7px;
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 4px;
        background: rgba(255, 255, 255, 0.15);
        color: #ffffff;
        font-size: 10px;
        font-weight: 800;
        line-height: 1;
        text-transform: uppercase;
        cursor: pointer;
    }

    .listing-hide:hover,
    .listing-hide:focus-visible {
        background: #ea580c;
        border-color: #ffffff;
    }

    .listing-reopen {
        display: none;
        flex: 0 0 28px;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        margin-left: 3px;
        padding: 10px 0;
        border: 1.5px solid #004085;
        border-radius: 5px;
        background: linear-gradient(180deg, #0f172a 0%, #004085 45%, #0f172a 100%);
        color: #ffffff;
        box-shadow: 2px 0 8px rgba(0, 0, 0, 0.18);
        cursor: pointer;
    }

    .listing-reopen span {
        writing-mode: vertical-lr;
        transform: rotate(180deg);
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .listing-reopen:hover,
    .listing-reopen:focus-visible {
        background: linear-gradient(180deg, #004085 0%, #0284c7 45%, #004085 100%);
        border-color: #38bdf8;
    }

    [data-listing-layout].is-listing-collapsed > [data-listing-panel] {
        display: none !important;
    }

    [data-listing-layout].is-listing-collapsed > .listing-reopen {
        display: flex;
    }

    [data-listing-layout].is-listing-collapsed > [data-listing-content] {
        flex: 1 1 0 !important;
        max-width: none !important;
        min-width: 0;
    }
</style>
@include('training.partials.listing_reopen_glow')
