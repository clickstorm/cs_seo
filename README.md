# [clickstorm] SEO

Clickstorm SEO is a TYPO3 extension that enables important on-page features for search engine optimization (SEO) 
and expands the page settings e.g. with a preview for google search results. 

Feel free to test and give feedback. 

## Optional AI alt text suggestions

Install and activate `b13/aim` (compatible with the 0.5 API, starting at 0.5.1) to
enable suggestions in the File SEO module. Install a provider bridge and configure
a vision-capable provider, model and credentials **in AiM**, not in cs_seo.
Provider selection, fallbacks, capability permissions, budgets, rate limits and
AI request logging remain AiM's responsibility. Rebuild TYPO3's dependency
injection container after installing or removing AiM. Without AiM, the existing
manual editing workflow remains available.

The editor explicitly requests five distinct suggestions in their backend
language. Each suggestion is validated as plain text with at most 125 Unicode
characters, including spaces. This is an editorial limit, not a WCAG requirement.
Invalid, incomplete, duplicate or overlong responses produce an error; they are
not silently truncated or automatically retried with another paid request.

Only the selected image is sent for analysis, as base64-encoded image content
through AiM rather than a public URL. Supported originals (JPEG, PNG, WebP, GIF)
up to 4 MiB are sent unchanged. Larger files are sent as a PNG rendition bounded
by 1600 x 1600 pixels; if scaling fails, the original is used up to 10 MiB.
Unsupported formats and payloads above 10 MiB are rejected.
Provider/privacy configuration must permit sending the image to the selected
provider. cs_seo does not send other records, public URLs or existing metadata.

The authenticated, CSRF-protected POST endpoint requires access to `media_csseo`,
the live workspace, metadata table/field editing permission and FAL `read` and
`editMeta` access to the requested image. AiM additionally enforces its own
provider/capability permissions and usage limits.

Choosing a suggestion only updates the existing alt text form field. Editors can
change it further and save using the existing workflow. There is no automatic
save, approval process or bulk generation. SEO title and description suggestions
are not part of this integration.

## More information

  * [TYPO3 Repository] - Official download page
  * [Extension Manual] - Official documentation with all features and configurations
  * [clickstorm Blog] - Current information in german



[TYPO3 Repository]: <https://typo3.org/extensions/repository/view/cs_seo>
[Extension Manual]: <https://docs.typo3.org/p/clickstorm/cs_seo/master/en-us/>
[clickstorm Blog]: <https://www.clickstorm.de/blog/>
[ChangeLog]: <https://github.com/clickstorm/cs_seo/releases>
