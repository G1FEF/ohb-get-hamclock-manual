A Wordpress plugin that displays the latest HamClock manual URL where the shortcode appears.

It reads the tags at https://api.github.com/repos/openhamclock/hamclock/tags

Puts all the "name" fields in an array, ignoring anything not in the format "^v[0-9]{1,2}\.[0-9]{2}\.[0-9]$"
Sorts the array and selects the highest value, then outputs the link:

https://github.com/openhamclock/hamclock/releases/download/{$version}/HamClockKey.pdf
Where {$version} is the highest value from the above array.

The $version is also caced for an hour

