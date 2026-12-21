"""Operate only a local Docker Engine and these dedicated Compose projects."""
import argparse
from http.client import HTTPConnection, HTTPSConnection
import os
from pathlib import Path
import shutil
import ssl
import subprocess
import uuid
import time

HERE = Path(__file__).resolve().parent

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=["up", "init", "stop", "reset", "logs", "test", "config"])
    parser.add_argument("--suite", choices=["all", "retention"], default="all")
    options = parser.parse_args()
    action = options.action
    if options.suite != "all" and action != "test":
        parser.error("--suite is only available with test")
    desktop = Path(os.environ.get("LOCALAPPDATA", ".")) / "Programs/DockerDesktop/resources/bin/docker.exe"
    docker = shutil.which("docker") or (str(desktop) if desktop.is_file() else None)
    if not docker:
        parser.exit(1, "Docker CLI unavailable\n")
    # Ignore ambient Docker endpoint, project, env-file and override settings.
    env = {k:v for k,v in os.environ.items() if not k.startswith(("COMPOSE_", "DOCKER_","BUILDX_","BUILDKIT_"))}
    context = "desktop-linux" if os.name == "nt" else "default"
    base = [docker, "--context", context]
    endpoint = subprocess.check_output(base + ["context","inspect",context,"--format","{{(index .Endpoints \"docker\").Host}}"],
                                       text=True, env=env).strip()
    if not endpoint.startswith(("npipe:////./pipe/", "unix:///")):
        parser.exit(1, "Local Docker context required\n")
    project = "lic-phase2-test-" + uuid.uuid4().hex[:12] if action == "test" else "lic-phase2-dev"
    cmd = base + ["compose","--env-file",os.devnull,"-p",project,"-f",str(HERE/"compose.yaml")]
    if action != "test":
        cmd.extend(["-f",str(HERE/"dev.yaml")])
    def run(*args):
        subprocess.run(cmd + list(args), env=env, check=True, cwd=HERE)
    if action == "test":
        try:
            run("build","checks","web")
            run("up","-d","--wait","web")
            suite = ["php", "tools/local/retention.php"] if options.suite == "retention" else []
            if suite:
                run("run","--rm","--no-deps","checks","php","tools/maintenance/retention.php","--expirations")
            run("run","--rm","--no-deps","checks",*suite)
        finally:
            run("down","-v")
    elif action == "logs":
        run("logs","--tail","100","web")
    elif action == "stop":
        run("down")
    elif action == "config":
        run("config","--quiet")
    else:
        if action == "reset":
            run("down","-v")
        run("build","web")
        run("up","-d","--no-build","--wait","gateway")
        # Verify the host-facing route as well as Compose's internal health checks.
        cert = subprocess.check_output(cmd + ["exec","-T","web","cat","/run/lic/tls.crt"],
                                       cwd=HERE, env=env, text=True)
        tls = ssl.create_default_context(cadata=cert)
        for connect, path in [(lambda: HTTPSConnection("127.0.0.1",8443,context=tls,timeout=3), "/pages/connexion/"),
                              (lambda: HTTPConnection("127.0.0.1",8025,timeout=3), "/")]:
            for attempt in range(10):
                conn = connect()
                try:
                    conn.request("GET",path)
                    if conn.getresponse().status != 200:
                        raise OSError("Local gateway not ready")
                    break
                except OSError:
                    if attempt == 9:
                        raise
                    time.sleep(0.5)
                finally:
                    conn.close()
        print("OK HTTPS localhost:8443 and Mailpit 127.0.0.1:8025")

if __name__ == "__main__":
    main()
