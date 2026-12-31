# OHB Get HamClock Manual

Use a WordPress shortcode to display the URL of the HamClock User Guide PDF. The URL updates as new matching HamClock versions appear on GitHub.

## Installation

Requires WordPress 6.8 or later and PHP 8.0 or later.

1. Open the [latest release](https://github.com/G1FEF/ohb-get-hamclock-manual/releases/latest). Under **Assets**, download the ZIP whose name starts with `get-hamclock-manual-`. Leave it zipped.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Choose the ZIP, select **Install Now**, then **Activate Plugin**.

## Updates from GitHub

If you installed a version earlier than 1.3.0, upload the latest release ZIP once and choose **Replace current with uploaded**. Keep the plugin active so it can check GitHub during WordPress update checks.

Go to **Dashboard → Updates → Check again** to request a fresh check. When a newer stable release is available, select **Update now** under **Plugins → Installed Plugins**. To let WordPress install future releases automatically, select **Enable auto-updates** for this plugin.

No GitHub token is required. The server needs outbound HTTPS access to the GitHub API and release downloads. Only the versioned WordPress ZIP attached to a stable release is eligible.

## Display the manual URL

Add a **Shortcode** block to a page or post, paste the following shortcode and publish.

```text
[hamclock_manual_link]
```

The shortcode returns the full PDF URL as text. It does not generate a clickable button or embed the PDF.

## Choose the output

The examples below show what each option returns when the selected HamClock tag is `v4.34.0`.

| Shortcode | Example output |
| --- | --- |
| `[hamclock_manual_link output="all"]` (default) | `https://github.com/openhamclock/hamclock/releases/download/v4.34.0/HamClockUserGuide.pdf` |
| `[hamclock_manual_link output="version"]` | `4.34.0` |
| `[hamclock_manual_link output="base"]` | `https://github.com/openhamclock/hamclock/releases/download/v4.34.0` |
| `[hamclock_manual_link output="filename"]` | `HamClockUserGuide.pdf` |

## Refresh the version

The plugin checks the [HamClock tags](https://github.com/openhamclock/hamclock/tags) returned by GitHub and chooses the highest version matching the format `v4.34.0` or `v10.34.0`. Beta tags are skipped. The selected version is cached for one hour.

To check immediately, open **Get HamClock Manual** in the WordPress dashboard and select **Re-Sync**. If the plugin cannot find a matching version and has no cached result, the shortcode returns an empty string.

## Publishing a release

Update the version in `get-hamclock-manual.php` and the stable tag in `README.txt`. Commit and push the changes to `main`. From that commit, push a new version tag, replacing `vX.Y.Z` with the version you just prepared.

```sh
git tag -a vX.Y.Z -m "Release vX.Y.Z"
git push origin vX.Y.Z
```

The [release workflow](https://github.com/G1FEF/ohb-get-hamclock-manual/actions/workflows/release.yml) checks the tag against the plugin header, packages the tagged files under `get-hamclock-manual/` and publishes a GitHub release with `get-hamclock-manual-X.Y.Z.zip` attached. A version mismatch stops publication.
