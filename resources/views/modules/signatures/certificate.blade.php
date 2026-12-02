<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Signed Document &amp; Audit Certificate</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0F172A; max-width: 760px; margin: 40px auto; padding: 0 20px; }
        .header { background: #0F2942; color: #fff; padding: 20px; border-radius: 8px; }
        .audit { background: #F8FAFC; border: 1px solid #CBD5E1; padding: 16px; border-radius: 8px; margin-top: 24px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="margin:0;font-size:20px;">LedgerFlow Practice — Executed Agreement</h1>
        <p style="margin:4px 0 0;font-size:13px;opacity:.85;">Client: {{ $sig->client?->company_name }}</p>
    </div>

    @if($sig->proposal)
        <div style="margin-top:24px;">
            {!! $sig->proposal->rendered_html !!}
        </div>
    @endif

    <div class="audit">
        <h3 style="margin-top:0;">Electronic Signature Audit Certificate</h3>
        <p><strong>Signed By:</strong> {{ $typedName }} ({{ $sig->signer_email }})</p>
        <p><strong>Signed At (UTC):</strong> {{ $signedAt->toIso8601String() }}</p>
        <p><strong>Signer IP Address:</strong> {{ $signerIp }}</p>
        <p><strong>User Agent:</strong> {{ $userAgent }}</p>
        <p><strong>Request Token Reference:</strong> {{ substr($sig->token, 0, 16) }}...</p>
    </div>
</body>
</html>
