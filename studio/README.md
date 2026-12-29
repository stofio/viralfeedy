# Video Studio

This directory is an independent single-owner development build. No change to the parent app, its deployment workflow or its database is required to run it locally. See [PROGRESS.md](PROGRESS.md) for measured results and limitations. Nothing here is configured for unattended production deployment.

## Run locally on Linux

Use an unprivileged account with separate private storage, Python 3.12, Node 24, npm, FFmpeg and ffprobe (tested with 7.1.6, libass, libx264 and AAC), fontconfig and DejaVu Sans. Caveat Bold is optional for the hand-lettered titles. The renderer uses a Linux process group, flock and niceness. On Windows use WSL2. Keep more than 2 GiB free and leave headroom beyond that for projects. Start in this directory.

```sh
umask 077
export STUDIO_HOME="$HOME/.local/share/videostudio"
python3 -m venv "$HOME/.local/share/videostudio-env"
. "$HOME/.local/share/videostudio-env/bin/activate"
python -m pip install -r requirements.txt
npm install --ignore-scripts --no-audit --no-fund --package-lock=false
python store.py
```

The last command prompts twice for a new, independent password and revokes existing Studio sessions. Never use a parent application password. Keep STUDIO_HOME outside Git and the web root. Never copy production data into a public branch.

If Italian scratch narration is useful, run `python voice.py` once. It downloads four checksum-pinned meSpeak files into the private runtime. The app works without it when individual recordings are supplied. No runtime generator calls any paid service. meSpeak is a separate GPL program from [this revision](https://github.com/mikolalysenko/mespeak/tree/5edce8f28455a74af54273fe60358c5098ed8f89). Do not redistribute the installed runtime without meeting its license obligations. See [vendor/NOTICE](vendor/NOTICE) for the MIT rendering components.

Start these processes separately from this directory with the same environment and virtual environment in both shells.

```sh
python -m uvicorn server:app --host 127.0.0.1 --port 8712
```

```sh
python worker.py
```

Open [the local workspace](http://127.0.0.1:8712/studio/). The default Origin and cookie settings are for that exact loopback address. One account owns all projects. Keep both processes running. Closing a tab has no effect on a queued job.

## First edit

1. Optionally create a channel. New projects copy its language, format and starting style.
2. Create a project and paste short narration phrases in Script, one per line. Use Create scenes. Additional imports append. Script stays available as the original draft.
3. Edit the storyboard text to control the rendered narration and captions. Notes are private directions. They do not generate artwork. Choose a drawing, screen title and style or use your own PNG/JPEG in B1 or B2. Review all six drawings since automatic assignment follows a fixed cycle.
4. Attach a recording for each scene or use the optional Italian draft voice. To prepare a short recording run `ffmpeg -i input.m4a -ac 1 -ar 48000 -c:a pcm_s16le voice.wav`. Use 0.5 to 60 seconds per file. An attached WAV always wins over speech synthesis. Keep captions short. Check any changed line against its recording.
5. Render a scene at Draft, then play the result. Choose the quality before rendering the whole project. The latest successful result can be from an earlier revision. Check its revision next to the player. The queue keeps the last 100 jobs visible. Download the MP4, SRT, VTT or project JSON. An exported JSON file alone excludes media.
6. Use Script → Version history to restore a previous revision or make a copy. In a save conflict, make a copy before reloading. A failed job can be retried from the original snapshot after correcting a missing dependency. For edits, submit a new render.

## Open the private example

Extract the separate sample pack outside the repository. With the local server running, in a shell set up as above, run the following with the path to the extracted JSON. The importer asks for the local password and uploads the six WAVs through the normal validated API. It creates a new independent project and leaves existing work untouched.

```sh
python import_project.py /path/to/Project/Due-spunte-blu.json
```

Refresh Projects. Select HD 720, leave 24 fps and captions on, and render the full video. The example has phrase-level timings within scenes. Replacing a recording or editing narration resets the changed scene to one caption. Use short individual scenes when authoring new scripts. Change the project ratio and each scene's style to try other compositions.

## Run regression tests

```sh
node tests/editor.cjs
python tests/workflow.py
```

The second test creates disposable state and launches a real local API and worker. If installed, the optional Italian voice files are copied into that test directory. To test exact recreation, append the path of the extracted example JSON to the second command. Keep the reference MP4 in the parent of Project. See [OPS.md](OPS.md) before considering a hosted deployment.
