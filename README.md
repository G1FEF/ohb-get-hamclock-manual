# Get HamClock Manual

Use a WordPress shortcode to display the URL of the HamClock User Guide PDF. The URL updates as new matching HamClock versions appear on GitHub.

## Installation

Requires WordPress 6.8 or later and PHP 8.0 or later.

1. Open the [latest release](https://github.com/G1FEF/ohb-get-hamclock-manual/releases/latest). Under **Assets**, download the ZIP whose name starts with `get-hamclock-manual-`. Leave it zipped.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Choose the ZIP, select **Install Now**, then **Activate Plugin**.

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
