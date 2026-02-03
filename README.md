Documentation for Multi-Website Hosting + DNS + Database + Mail Relay 

1 OVERALL ARCHITECTURE
                   DNS SERVER (BIND9)
                         |
        -------------------------------------------
        |           |            |              |
   a.example.com  b.example.com  c.example.com  d.example.com
        |           |            |              |
                    WEB SERVER (NGINX)
                    IP: 192.168.1.212
        |           |            |              |
   Website A   Website B     Website C      Website D
   (PHP+DB)   (phpMyAdmin)   (Static)       (Static)
        |
        +--> MySQL Database
        |
        +--> MAIL SERVER (Relay VM)
               IP: 192.168.122.251
               Postfix + Gmail SMTP


2 ENVIRONMENT DETAILS
Web Server
OS: Ubuntu
IP: 192.168.1.212
Services: Nginx, PHP-FPM, MySQL, Postfix
Role: Host 4 websites + send mail
DNS Server
OS: Ubuntu
Service: BIND9
Domain: example.com
Mail Server (VM)
OS: Ubuntu
IP: 192.168.122.251
Hostname: mail.example.com
Service: Postfix (Relay)
SMTP Relay: Gmail (App Password)

3 DNS SERVER SETUP (BIND9)
3.1 Install DNS Server
sudo apt update
sudo apt install bind9 dnsutils -y


3.2 Zone Configuration
/etc/bind/named.conf.local
zone "example.com" {
    type master;
    file "/etc/bind/db.example.com";
};


3.3 Forward Zone File
 /etc/bind/db.example.com
$TTL 86400
@   IN  SOA ns1.example.com. admin.example.com. (
        2026020201
        3600
        1800
        604800
        86400
)

@       IN  NS      ns1.example.com.
ns1     IN  A       192.168.1.212

a       IN  A       192.168.1.212
b       IN  A       192.168.1.212
c       IN  A       192.168.1.212
d       IN  A       192.168.1.212
mail    IN  A       192.168.122.251


Restart & test:
sudo systemctl restart bind9
dig a.example.com

4 NGINX + PHP SETUP (WEB SERVER)
sudo apt update
sudo apt install nginx php-fpm php-mysql -y


5 WEBSITE DIRECTORY STRUCTURE
/var/www/
├── a.example.com
│   └── index.php
├── b.example.com
│   └── (phpMyAdmin)
├── c.example.com
│   └── index.html
├── d.example.com
│   └── index.html

Create directories:
sudo mkdir -p /var/www/{a,b,c,d}.example.com
sudo chown -R www-data:www-data /var/www



6 NGINX VIRTUAL HOST CONFIGS
Website A – PHP + MySQL + Mail
 /etc/nginx/sites-available/a.example.com
server {
    listen 80;
    server_name a.example.com;

    root /var/www/a.example.com;
    index index.php index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
}


Website B – phpMyAdmin
 /etc/nginx/sites-available/b.example.com
server {
    listen 80;
    server_name b.example.com;

    root /usr/share/phpmyadmin;
    index index.php;

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
}


Website C
 /etc/nginx/sites-available/c.example.com
server {
    listen 80;
    server_name c.example.com;
    root /var/www/c.example.com;
    index index.html;
}


Website D
 
/etc/nginx/sites-available/d.example.com
server {
    listen 80;
    server_name d.example.com;
    root /var/www/d.example.com;
    index index.html;
}

Enable sites:
sudo ln -s /etc/nginx/sites-available/*.example.com /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx



7 MYSQL DATABASE SETUP
sudo apt install mysql-server -y

CREATE DATABASE project_db;
CREATE USER 'webuser'@'localhost' IDENTIFIED BY 'Web@12345';
GRANT ALL PRIVILEGES ON project_db.* TO 'webuser'@'localhost';
FLUSH PRIVILEGES;



8 WEBSITE A – PHP APPLICATION
 /var/www/a.example.com/index.php
<?php
$conn = new mysqli("localhost","webuser","Web@12345","project_db");

if(isset($_POST['submit'])) {
    $name = $_POST['name'];
    $pass = $_POST['password'];
    $conn->query("INSERT INTO users(name,password) VALUES('$name','$pass')");
    mail("yourgmail@gmail.com","New Entry","User $name added");
}
?>

<form method="post">
Name: <input name="name"><br>
Password: <input name="password"><br>
<input type="submit" name="submit">
</form>



9 PHPMYADMIN (WEBSITE B)
sudo apt install phpmyadmin -y

Access:
http://b.example.com

Login:
Username: webuser
Password: Web@12345


10 MAIL SERVER SETUP (RELAY VM)
Install Postfix
sudo apt update
sudo apt install postfix mailutils -y

Mode: Internet Site
Mail name: example.com

Postfix Config
 /etc/postfix/main.cf
myhostname = mail.example.com
mydomain = example.com
myorigin = $mydomain

inet_interfaces = all
inet_protocols = ipv4

relayhost = [smtp.gmail.com]:587

smtp_sasl_auth_enable = yes
smtp_sasl_password_maps = hash:/etc/postfix/sasl_passwd
smtp_sasl_security_options = noanonymous
smtp_sasl_tls_security_options = noanonymous

smtp_use_tls = yes
smtp_tls_security_level = encrypt
smtp_tls_CAfile = /etc/ssl/certs/ca-certificates.crt

mydestination = localhost
mynetworks = 127.0.0.0/8, 192.168.122.0/24

Gmail Credentials
 /etc/postfix/sasl_passwd
[smtp.gmail.com]:587 yourgmail@gmail.com:APP_PASSWORD


Apply:
sudo postmap /etc/postfix/sasl_passwd
sudo chmod 600 /etc/postfix/sasl_passwd*
sudo systemctl restart postfix



11 WEB SERVER MAIL CONFIG
 
/etc/postfix/main.cf
myhostname = web.example.com
myorigin = /etc/mailname
inet_interfaces = loopback-only
inet_protocols = ipv4
relayhost = [192.168.122.251]:25

sudo systemctl restart postfix



12 FINAL TEST
echo "Mail from Web Server" | mail -s "WEB → MAIL RELAY TEST" yourgmail@gmail.com
tail -f /var/log/mail.log


Expected:
relay=smtp.gmail.com
status=sent
