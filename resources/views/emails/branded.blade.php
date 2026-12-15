<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Inter,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:{{ brand('primary_color', '#1D4ED8') }};padding:20px 28px;">
                            @if (setting('brand.logo'))
                                <img src="{{ asset('storage/'.setting('brand.logo')) }}" alt="{{ brand('name') }}" style="height:36px;display:block;">
                            @else
                                <span style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:-0.4px;">{{ brand('name') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 14px;font-size:20px;line-height:1.3;">{{ $subjectLine }}</h1>
                            <div style="font-size:15px;line-height:1.65;color:#334155;">
                                {!! nl2br(e($bodyText)) !!}
                            </div>

                            <p style="margin:26px 0 0;">
                                <a href="{{ url('/') }}" style="display:inline-block;background:{{ brand('accent_color', '#0EA5E9') }};color:#111827;text-decoration:none;font-weight:700;padding:11px 18px;border-radius:10px;font-size:14px;">
                                    Visit {{ brand('name') }}
                                </a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;line-height:1.6;">
                            <strong style="color:#334155;">{{ brand('name') }}</strong><br>
                            {{ brand('address') }}<br>
                            {{ brand('phone') }} · <a href="mailto:{{ brand('support_email') ?: brand('email') }}" style="color:{{ brand('primary_color', '#1D4ED8') }};">{{ brand('support_email') ?: brand('email') }}</a>
                            @if (gst_registered() && brand('gstin'))<br>GSTIN {{ brand('gstin') }}@endif
                            @if (brand('social_instagram'))
                                <br><a href="{{ brand('social_instagram') }}" style="color:{{ brand('primary_color', '#1D4ED8') }};">Instagram</a>
                            @endif
                            @if (! empty($policySlug) && ! empty($policyLabel))
                                <br><a href="{{ route('pages.show', $policySlug) }}" style="color:{{ brand('primary_color', '#1D4ED8') }};">{{ $policyLabel }}</a>
                            @endif
                            <br><span style="color:#94a3b8;">You received this email because of your account activity. Reply to this email or write to {{ brand('support_email') ?: brand('email') }} for help.</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
