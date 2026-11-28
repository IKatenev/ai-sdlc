"""Local test hosting server for T8. Usage: t8_server.py sftp|ftp <root> <port> <user> <pass>"""
import asyncio, sys


def ftp(root, port, user, pw):
    from pyftpdlib.authorizers import DummyAuthorizer
    from pyftpdlib.handlers import FTPHandler
    from pyftpdlib.servers import FTPServer
    a = DummyAuthorizer(); a.add_user(user, pw, root, perm="elradfmwMT")
    h = FTPHandler; h.authorizer = a; h.passive_ports = range(60000, 60500)
    FTPServer(("127.0.0.1", port), h).serve_forever()


def sftp(root, port, user, pw):
    import asyncssh

    class S(asyncssh.SSHServer):
        def begin_auth(self, username): return True
        def password_auth_supported(self): return True
        def validate_password(self, username, password): return username == user and password == pw

    async def main():
        keys = [asyncssh.generate_private_key("ssh-rsa", key_size=2048), asyncssh.generate_private_key("ssh-ed25519")]
        kex = [k.decode() for k in asyncssh.kex.get_kex_algs()] + ["diffie-hellman-group14-sha1"]
        await asyncssh.listen("127.0.0.1", port, server_factory=S, server_host_keys=keys,
                              kex_algs=kex, signature_algs=["rsa-sha2-256", "rsa-sha2-512", "ssh-rsa", "ssh-ed25519"],
                              sftp_factory=lambda chan: asyncssh.SFTPServer(chan, chroot=root), allow_scp=True,
                              process_factory=lambda p: (p.stdout.write("Shell access is not available on this plan.\n"), p.exit(1)))
        await asyncio.Future()
    asyncio.run(main())


if __name__ == "__main__":
    proto, root, port, user, pw = sys.argv[1], sys.argv[2], int(sys.argv[3]), sys.argv[4], sys.argv[5]
    (sftp if proto == "sftp" else ftp)(root, port, user, pw)
