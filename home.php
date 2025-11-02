<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Our Banking Service</title>
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #26b34b;
            --text-color: #202124;
            --background-color: #f8f9fa;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--background-color);
        }

        .container {
            width: 80%;
            margin: auto;
            overflow: hidden;
        }

        /* Header Styles */
        header {
            background: var(--primary-color);
            color: #fff;
            padding-top: 30px;
            min-height: 70px;
            border-bottom: var(--secondary-color) 3px solid;
        }

        header a {
            color: #fff;
            text-decoration: none;
            text-transform: uppercase;
            font-size: 16px;
            font-weight: bold;
        }

        header li {
            float: left;
            display: inline;
            padding: 0 20px 0 20px;
        }

        header #branding {
            float: left;
        }

        header #branding h1 {
            margin: 0;
        }

        header nav {
            float: right;
            margin-top: 10px;
        }

        header .highlight,
        header .current a {
            color: var(--secondary-color);
            font-weight: bold;
        }

        header a:hover {
            color: #65ff06;
        }

        /* Showcase */
        #showcase {
            min-height: 400px;
            background: url('Images/home.jpg') no-repeat center center/cover;
            text-align: center;
            color: #fff;
            position: relative;
        }

        #showcase::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            /* Dark overlay for better text visibility */
        }

        #showcase .container {
            position: relative;
            z-index: 1;
        }

        #showcase h1 {
            margin-top: 100px;
            font-size: 55px;
            margin-bottom: 10px;
        }

        #showcase p {
            font-size: 20px;
        }

        /* Login/Signup Buttons */
        .button {
            display: inline-block;
            font-size: 18px;
            color: #fff;
            background: var(--primary-color);
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .button:hover {
            background: var(--secondary-color);
        }

        /* Services Section */
        #services {
            margin-top: 20px;
        }

        #services .box {
            float: left;
            text-align: center;
            width: 30%;
            padding: 10px;
            margin: 1.66%;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        #services .box:hover {
            transform: translateY(-5px);
        }

        #services h3 {
            margin-bottom: 10px;
        }

        /* About Section */
        #about {
            background: #fff;
            padding: 20px;
            margin-top: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        /* Footer */
        footer {
            padding: 20px;
            margin-top: 20px;
            color: #ffffff;
            background-color: var(--primary-color);
            text-align: center;
        }

        /* Media Queries */
        @media(max-width: 768px) {

            header #branding,
            header nav,
            header nav li,
            #services .box {
                float: none;
                text-align: center;
                width: 100%;
            }

            header {
                padding-bottom: 20px;
            }

            #showcase h1 {
                margin-top: 40px;
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1><span class="highlight">Secure</span> Bank</h1>
            </div>
            <nav>
                <ul>
                    <li class="current"><a href="#home">Home</a></li>                  
                    <li><a href="Client/login.php">Client Portal</a></li>
                    <li><a href="Admin/admin_login.php">Admin Portal</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section id="showcase">
        <div class="container">
            <h1>Welcome to Secure Bank</h1>
            <p>Experience secure and efficient banking at your fingertips</p>
            <a href="Client/login.php" class="button">Login</a>
            <a href="Client/register.php" class="button">Sign Up</a>
        </div>
    </section>

    <section id="services">
        <div class="container">
            <div class="box">
                <h3>Online Banking</h3>
                <p>Manage your accounts, transfer funds, and pay bills online with ease.</p>
            </div>
            <div class="box">
                <h3>Mobile Banking</h3>
                <p>Bank on-the-go with our secure and user-friendly mobile app.</p>
            </div>
            <div class="box">
                <h3>Secure Transactions</h3>
                <p>Rest easy knowing your transactions are protected by state-of-the-art security.</p>
            </div>
        </div>
    </section>

    <section id="about">
        <div class="container">
            <h2>About Secure Bank</h2>
            <p>Secure Bank is committed to providing top-notch banking services with a focus on security, convenience,
                and customer satisfaction. With years of experience in the financial sector, we strive to meet all your
                banking needs while ensuring the safety of your assets.</p>
        </div>
    </section>

    <footer>
        <p>&copy; 2023 Secure Bank. All rights reserved.</p>
    </footer>
</body>

</html>