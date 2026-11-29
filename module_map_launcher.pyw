"""Double-click launcher for the NoxRadius Module Mapper (no console window)."""

import os
import sys
import tkinter as tk
import tkinter.messagebox

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

try:
    from module_map_app.gui import run_gui
except Exception as exc:  # keep the error visible when launched by double-click
    tk.messagebox.showerror("NoxRadius Module Mapper", f"Failed to start:\n{exc}")
    raise

run_gui()
