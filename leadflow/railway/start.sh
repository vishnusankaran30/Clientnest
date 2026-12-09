#!/bin/sh
# One service runs the website, the queue worker and the scheduler, because all three
# need the same disk: a CSV uploaded through the website is read by the worker.

# Restart loops: the worker exits every hour (frees memory), and on the very first
# deploy it fails until the migrations have created its tables.
(while true; do php artisan queue:work --tries=3 --max-time=3600; sleep 5; done) &
(while true; do php artisan schedule:work; sleep 5; done) &

# Railpack's own Laravel start script: migrates, caches config and serves the site.
exec /start-container.sh
