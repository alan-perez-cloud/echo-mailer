"""Servidor de correo de mentira para el video: acepta todo y no entrega nada a nadie."""
import socketserver


class Buzon(socketserver.StreamRequestHandler):
    def di(self, t):
        self.wfile.write((t + "\r\n").encode())

    def handle(self):
        self.di("220 demo")
        while linea := self.rfile.readline():
            o = linea.decode("latin-1").strip().upper()
            if o.startswith("EHLO"):
                self.di("250-demo\r\n250 AUTH LOGIN PLAIN")
            elif o.startswith("AUTH LOGIN"):
                self.di("334 VXNlcm5hbWU6")
                self.rfile.readline()
                self.di("334 UGFzc3dvcmQ6")
                self.rfile.readline()
                self.di("235 ok")
            elif o.startswith("AUTH"):
                self.di("235 ok")
            elif o == "DATA":
                self.di("354 sigue")
                while self.rfile.readline().rstrip(b"\r\n") != b".":
                    pass
                self.di("250 ok")
            elif o == "QUIT":
                return self.di("221 chau")
            else:
                self.di("250 ok")


class Servidor(socketserver.ThreadingTCPServer):
    allow_reuse_address = daemon_threads = True


if __name__ == "__main__":
    Servidor(("127.0.0.1", 2525), Buzon).serve_forever()
