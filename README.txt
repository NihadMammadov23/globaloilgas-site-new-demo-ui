GLOBAL OIL & GAS INNOVATIONS — WEBSITE FOR globaloilgas.kz
Instructions (Azərbaycan dili + English): 1-Global-site-installation-AZ-EN.pdf (upload) and 2-Global-site-requests-to-email-AZ-EN.pdf (e-mail)

1. Upload EVERYTHING from this folder (including the hidden .htaccess files) into the site's root folder
   on the hosting (public_html / www / htdocs). Requires PHP 7.4 or newer.
2. Mail for the «Подбор решения» page: open api/mail-config.php and fill in 'to', 'smtp_user', 'smtp_pass'
   (Mail.ru app password). Test: api/mail-test.php?key=... (see PDF file 2, section 4).
3. Turn on HTTPS in the hosting panel, then remove # in the two lines at the top of .htaccess.

Files:
index.html            the whole site (all pages, RU/KZ/EN)
img/ vid/            pictures and videos
spin4/ spin3/         3D turntables (video; spin3 = fallback frames for phones in power-saving mode)
fonts/ js/            Onest font, 3D logo script (licences inside)
api/request.php       sends requests from «Подбор решения» to e-mail; backup copies in api/requests/
api/mail-config.php   mail settings (the only file you need to edit)
api/mail-test.php     test page for the mail settings
api/quotes.php        ticker: National Bank of Kazakhstan rates; Brent/WTI need api/av-key.txt (optional)
.htaccess             old *.html addresses -> home page, video types, caching, https switch
