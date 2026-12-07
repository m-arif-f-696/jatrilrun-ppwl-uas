<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Jatrilrun' }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #E8E5E2; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #E8E5E2; padding: 48px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 696px; width: 100%;">
                    <tr>
                        <td style="background-color: #F2F2F2; border-radius: 20px; overflow: hidden;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                {{-- Header gelap dengan logo putih --}}
                                <tr>
                                    <td align="center" style="background-color: #171717; padding: 32px 24px;">
                                        <img src="{{ asset('images/logo/logo-light.svg') }}" alt="Jatrilrun" width="112" height="56" style="display: block; width: 112px; height: 56px; object-fit: contain; border: 0;">
                                    </td>
                                </tr>
                                {{-- Garis aksen brand --}}
                                <tr>
                                    <td style="height: 4px; background-color: #D83D00; line-height: 4px; font-size: 4px;">&nbsp;</td>
                                </tr>
                                {{-- Konten utama --}}
                                <tr>
                                    <td style="padding: 40px; background-color: #F2F2F2;">
                                        <h1 style="margin: 0 0 24px 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 36px; font-weight: 700; line-height: 40px; color: #171717;">
                                            {{ $title }}
                                        </h1>

                                        <p style="margin: 0 0 24px 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 16px; font-weight: 400; line-height: 24px; color: #5B5551;">
                                            {{ $body ?? ($content ?? '') }}
                                        </p>

                                        @if (! empty($actionUrl) && ! empty($actionText))
                                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px 0;">
                                                <tr>
                                                    <td align="center" style="border-radius: 12px; background-color: #D83D00;">
                                                        <a href="{{ $actionUrl }}" target="_blank" rel="noopener" style="display: inline-block; padding: 14px 24px; font-family: 'DM Sans', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 600; line-height: 20px; color: #FFFFFF; text-decoration: none; border-radius: 12px;">
                                                            {{ $actionText }}
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                            <p style="margin: 0 0 24px 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 12px; font-weight: 400; line-height: 18px; color: #5B5551; word-break: break-all;">
                                                Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:<br>
                                                <a href="{{ $actionUrl }}" style="color: #A62F00; text-decoration: underline;">{{ $actionUrl }}</a>
                                            </p>
                                        @endif

                                        @if (! empty($outro))
                                            <p style="margin: 0 0 24px 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 400; line-height: 22px; color: #5B5551;">
                                                {{ $outro }}
                                            </p>
                                        @endif

                                        <p style="margin: 0 0 4px 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 400; line-height: 20px; color: #5B5551;">
                                            Salam hangat,
                                        </p>
                                        <p style="margin: 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 500; line-height: 20px; color: #171717;">
                                            Tim Jatrilrun
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="padding: 24px 0 0 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 12px; font-weight: 400; line-height: 16px; color: #5B5551;">
                            Jatrilrun 2026. All Rights Reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
