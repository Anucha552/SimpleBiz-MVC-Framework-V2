<style>
    * { box-sizing: border-box; }
    body {
        margin: 0;
        background: #f3f5f9;
        color: #172033;
        font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
    }
    main { max-width: 860px; margin: 0 auto; padding: 48px 24px; }
    .badge {
        display: inline-block;
        color: #a32135;
        background: #fde9ec;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: .04em;
    }
    h1 { margin: 20px 0 8px; font-size: 32px; }
    .intro { color: #59667a; margin: 0 0 24px; }
    .card { background: #fff; border: 1px solid #dfe4ec; border-radius: 12px; overflow: hidden; }
    .card-heading { padding: 20px 24px; border-bottom: 1px solid #e8ebf0; }
    .card-heading h2 { margin: 0; font-size: 18px; }
    dl { margin: 0; }
    .detail { padding: 18px 24px; border-bottom: 1px solid #e8ebf0; }
    .detail:last-child { border-bottom: 0; }
    dt { color: #59667a; font-size: 13px; font-weight: 700; margin-bottom: 8px; }
    dd {
        margin: 0;
        font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        font-size: 15px;
        line-height: 1.6;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }
    .message { color: #a32135; }
    .error-copy { padding: 20px 24px; line-height: 1.6; overflow-wrap: anywhere; }
    .error-copy p { margin: 0; white-space: pre-wrap; }
    .error-copy p + p { margin-top: 12px; }
    .note { color: #59667a; font-size: 14px; line-height: 1.6; margin-top: 24px; }
    a { color: #2755a3; }
    @media (max-width: 480px) {
        main { padding: 32px 16px; }
        h1 { font-size: 26px; }
        .card-heading, .detail, .error-copy { padding: 16px; }
    }
</style>
