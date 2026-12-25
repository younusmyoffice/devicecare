# Independent demo walkthrough

Use an approved checkout containing this guide. Require Git, Docker Compose v2, Make, internet for dependencies and a free loopback port 18080. Use a new directory and a unique Compose project name to avoid sharing any volumes. Start the timer before cloning.

~~~sh
git clone https://github.com/younusmyoffice/devicecare.git devicecare-pilot
cd devicecare-pilot
git checkout --detach APPROVED_COMMIT
git rev-parse HEAD
export COMPOSE_PROJECT_NAME=dc_pilot_01
make up
docker compose ps -a
make demo
curl -fsS http://127.0.0.1:18080/up
~~~

Replace APPROVED_COMMIT with the supplied revision and change the project name if already used. Wait for init to exit successfully. Seed once on a fresh project. Record the time to first usable page at http://127.0.0.1:18080. See [synthetic accounts](../getting-started/demo.md). Use a private browser window per role. Never follow outbound links or enter real contact details.

| Task | Action | Evidence of success |
|---|---|---|
| Repair | Open /repair/book, choose a laptop, service, available mode and weekday slot. Use the local OTP and a fictional address in PIN 560038 if needed. | Record the synthetic reference and locate the same booking in the staff panel. |
| Buyback | Try /sell/quote with a sample device. Change the condition and compare the result. | Explain what is estimated and what depends on inspection. Stop before pickup or payout. |
| Collection | Try /e-waste/schedule-pickup. Select an available material, unit and slot. | Explain the quantity and confirmation step. Record any unavailable choices. Avoid dispatch. |

If setup fails, collect a redacted excerpt from docker compose logs --tail=30 init web. Do not share raw logs. Run make down in the same shell when done. Volumes remain for a retest. Complete the [feedback guide](FEEDBACK_GUIDE.md).
