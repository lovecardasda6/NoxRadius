from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parent))

try:
    from blueprint_app.gui import run_gui

    run_gui()
except Exception as exc:
    import tkinter.messagebox as messagebox

    messagebox.showerror("Blueprint Studio failed", str(exc))
    raise
