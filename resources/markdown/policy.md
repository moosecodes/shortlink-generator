# Privacy Policy

_Last updated: December 16, 2026_

> Shortlinks is a portfolio project. This policy describes what the software stores and why, so you can make an informed choice before using a running copy of it.

## What we collect

**When you create an account**

- Your name, email address and a hashed password.
- When you confirmed your email address. You need to confirm it before you can create links.
- Optional: a profile photo and two-factor authentication settings.

**When you create a link**

- The destination URL, an optional title, the short code and any UTM or custom parameters you add.

**When someone opens a short link**

For each click, we store:

- the visitor's IP address
- the referring page, if the browser sends one
- the time of the click
- whether it came from a QR code scan

The first time an IP address opens a link, we also store the browser's user agent and an approximate location (country, region, city and coordinates) derived from that IP address.

## How location is determined

Locations are looked up in a copy of the MaxMind GeoLite2 database stored on our own server. Visitor IP addresses are **not** sent to a third-party location service.

## How we use this information

- To redirect visitors to the right destination.
- To show link owners their analytics: clicks, unique visitors, QR scans and visitor countries.
- To keep the service working and secure, including rate limiting and preventing abuse.

We do not sell personal information or use it for advertising.

## Cookies

We use only the cookies needed to run the service:

- a session cookie that keeps you signed in
- a CSRF token cookie that protects forms

Your light or dark theme choice is stored in your browser's local storage and never leaves your device.

## Third-party services

- **Stripe** processes payments if you subscribe. We don't store card numbers.
- **Resend** delivers our emails, such as address verification and password resets. It receives your email address and the message content.
- **Google Maps** displays the visitor map on analytics pages. Google receives your browser's request to load the map, and the map markers show approximate visitor locations, never IP addresses.

## Who can see your data

- Link analytics are visible only to the account that owns the link.
- Links could once be created without an account. Those older links have no owner, so nobody can view their analytics.

## Retention and deletion

- **Links made without an account** (no longer possible) expire 30 days after they were created.
- **Account deletion:** you can delete your account at any time from your profile. This permanently removes your account, your links and their analytics.

## Contact

Questions about this policy can be raised through the project's GitHub repository.
