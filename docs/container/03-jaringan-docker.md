# Jaringan Docker

Semua service berada di jaringan internal Docker Compose.
Hanya nginx yang dipublikasikan ke host (port 8081 ke port 80 container),
sedangkan app dan database tidak dibuka ke luar.