"""Regression tests for PHP execution in the Module Mapper Run Tests button.

Run: python tests/test_php_run_tests_20261129_131237.py
"""

from __future__ import annotations

import shutil
import sys
import tempfile
import unittest
from pathlib import Path
from subprocess import CompletedProcess
from unittest import mock

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

from module_map_app import gui  # noqa: E402
from module_map_app.gui import ModuleMapperApp  # noqa: E402
from module_map_app.model import DEFAULT_DATA_PATH  # noqa: E402


class PhpCliDetectionTests(unittest.TestCase):
    def test_which_is_preferred(self) -> None:
        with mock.patch("module_map_app.gui.shutil.which",
                        return_value=r"C:\fake\php.exe"):
            self.assertEqual(Path(r"C:\fake\php.exe"), gui.find_php_cli())

    def test_laragon_php_back_exe_is_detected(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            version_dir = root / "php-8.1.10-Win32-vs16-x64"
            version_dir.mkdir()
            executable = version_dir / "php-back.exe"
            executable.write_text("", encoding="utf-8")

            with mock.patch("module_map_app.gui.shutil.which", return_value=None), \
                    mock.patch("module_map_app.gui.PHP_SEARCH_ROOTS", (root,)):
                self.assertEqual(executable, gui.find_php_cli())


class RunTestsPhpTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temp = tempfile.TemporaryDirectory()
        self.root = Path(self.temp.name)
        self.map_path = self.root / "module_map.json"
        shutil.copyfile(DEFAULT_DATA_PATH, self.map_path)

        tests_dir = self.root / "tests"
        tests_dir.mkdir()
        (tests_dir / "test_dummy.py").write_text("", encoding="utf-8")
        (tests_dir / "test_dummy.php").write_text("<?php\n", encoding="utf-8")

        self.app = ModuleMapperApp(self.map_path)
        self.app.withdraw()
        self.app.update()
        self.fake_php = self.root / "php.exe"

    def tearDown(self) -> None:
        self.app.destroy()
        self.temp.cleanup()

    def _fake_run(self, command: list[str], **_kwargs) -> CompletedProcess:
        return CompletedProcess(args=command, returncode=0, stdout="OK", stderr="")

    def test_run_tests_executes_python_and_php_scripts(self) -> None:
        with mock.patch("module_map_app.gui.PROJECT_ROOT", self.root), \
                mock.patch("module_map_app.gui.find_php_cli",
                           return_value=self.fake_php), \
                mock.patch("module_map_app.gui.subprocess.run",
                           side_effect=self._fake_run) as run, \
                mock.patch("module_map_app.gui.messagebox.showinfo") as info:
            self.app.action_run_tests()

        commands = [call.args[0] for call in run.call_args_list]
        self.assertEqual(2, len(commands))
        self.assertEqual(sys.executable, str(commands[0][0]))
        self.assertEqual(str(self.fake_php), str(commands[1][0]))
        message = info.call_args.args[1]
        self.assertIn("Python tests: 1/1 file(s) passed.", message)
        self.assertIn("PHP tests: 1/1 file(s) passed.", message)
        self.assertIn("PHP CLI:", message)

    def test_run_tests_skips_php_when_no_cli_found(self) -> None:
        with mock.patch("module_map_app.gui.PROJECT_ROOT", self.root), \
                mock.patch("module_map_app.gui.find_php_cli", return_value=None), \
                mock.patch("module_map_app.gui.subprocess.run",
                           side_effect=self._fake_run), \
                mock.patch("module_map_app.gui.messagebox.showinfo") as info:
            self.app.action_run_tests()

        message = info.call_args.args[1]
        self.assertIn("PHP tests: skipped (no PHP CLI found).", message)
        self.assertIn("SKIP  PHP test scripts", message)


if __name__ == "__main__":
    unittest.main(verbosity=2)
