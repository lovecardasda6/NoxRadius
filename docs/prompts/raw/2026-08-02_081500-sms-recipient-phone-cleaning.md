# Raw Prompt — SMS Recipient Phone Number Cleaning

**Timestamp:** 2026-08-02 08:15:00 UTC
**Change ID:** NXR-20260802-081500
**References:** NXR-20260802-075000, NXR-20260802-074600

Raw unedited requests from the user:

> remove/trim all the spaces and - in contact number

Earlier related request in the same session:

> please include, where i can send even without + in +63

Context: the user reported that in bulk SMS only the first number received the message; the app logs showed every recipient marked `sent` (gateway returned 200 for all), and the gateway app only physically delivered the first queued SMS. A live spaced test (two SMS ~10 s apart) was run against the gateway with the user's permission. The follow-up asked to strip spaces and dashes from contact numbers.
