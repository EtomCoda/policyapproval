<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title></title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        table,
        td,
        div,
        h1,
        p {
            font-family: Arial, sans-serif;
        }

        a:link {
            color: red;
        }

        a:hover {
            color: hotpink;
        }
    </style>
</head>

<body style="margin:0;padding:0;">
    <table role="presentation" style="width:100%;border-collapse:collapse;border:0;border-spacing:0;background:#ffffff;">
        <tr>
            <td align="center" style="padding:0;">
                <table role="presentation" style="width:602px;border-collapse:collapse;border:0 solid #cccccc;border-spacing:0;text-align:left;">
                    <tr>
                        <td style="padding:0;">
                            <table role="presentation" style="width:602px;border-collapse:collapse;border:0 solid #cccccc;border-spacing:0;text-align:left;">
                                <tr>
                                    <td align="left" style="padding:0;background:#efefef;">
                                        <img src="https://www.lbs.edu.ng/email/email-logo.png" alt="" width="174" style="height:auto;display:block;padding:15px;" />
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" style="padding:0;">
                                        <img src="https://www.lbs.edu.ng/email/email-header.png" alt="" width="100%" style="height:auto;display:block;" />
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:36px 30px 42px 30px;">
                                        <table role="presentation" style="width:100%;border-collapse:collapse;border:0;border-spacing:0;">
                                            <tr>
                                                <td style="padding:0 0 36px 0;color:#153643;">
                                                    <h1 style="font-size:24px;margin:0 0 20px 0;font-family:Arial,sans-serif;">Document Room Request Received</h1>
                                                    <p style="margin:0 0 12px 0;font-size:16px;line-height:24px;font-family:Arial,sans-serif;">
                                                        Your Document Room request <strong>{{ $docRoomRequest->reference }}</strong> has been received.<br /><br />
                                                        <strong style="font-size:16px;line-height:24px;font-family:Arial,sans-serif;">Requester:</strong> {{ $docRoomRequest->requester_name }}<br />
                                                        <strong style="font-size:16px;line-height:24px;font-family:Arial,sans-serif;">Purpose:</strong> {{ $docRoomRequest->purpose }}<br />
                                                        <strong style="font-size:16px;line-height:24px;font-family:Arial,sans-serif;">Status:</strong> {{ $docRoomRequest->status->name ?? 'Pending' }}<br />
                                                        <strong style="font-size:16px;line-height:24px;font-family:Arial,sans-serif;">Submitted At:</strong> {{ $docRoomRequest->created_at->format('Y-m-d H:i:s') }}<br />
                                                    </p>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td style="padding:30px;background:#243B5D;">
                                                    <table role="presentation" style="width:100%;border-collapse:collapse;border:0;border-spacing:0;font-size:9px;font-family:Arial,sans-serif;">
                                                        <tr>
                                                            <td style="padding:0;width:50%;" align="left">
                                                                <p style="margin:0;font-size:14px;line-height:16px;font-family:Arial,sans-serif;color:#ffffff;">
                                                                    Lagos Business School &copy; {{ date('Y') }}<br /><a href="https://www.lbs.edu.ng/contact" style="color:#ffffff;text-decoration:underline;">Unsubscribe</a>
                                                                </p>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
</body>

</html>
