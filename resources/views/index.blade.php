<!DOCTYPE HTML>
<html>
<head>
    <title>Анкета любителей GNU/LINUX</title>
    <meta charset="utf-8">
    <style>
        *{
            box-sizing: border-box;
            margin: 0px;
            padding: 0px;
        }
        .container{
            display:flex;
            width:100vw;
            height:100vh;
            border: 2px solid black;
            flex-direction:column;
            align-items: center;
            justify-content:space-around;
        }
        .header{
            width:90%;
            height: fit-content;
            min-height:20%;
            border: 10px double blue;
        }
        .wrap{
            width: 95%;
            height: fit-content;
            min-height: 70%;
            border: 2px solid red;
            display: flex;
            flex-direction:row;
            justify-content: flex-end;
            align-items: center;
        }
        .footer{
            width: 90%;
            height: fit-content;
            min-height: 10%;
            border: 2px solid blue;
            text-align:right;
        }
        .anketa{
            display: flex;
            width: 30%;
            height: fit-content;
            min-height: 100%;
            border: 2px solid blue;
            padding: 20px;
            flex-direction: column;
        }
        .ad{
            width: 40%;
            height: fit-content;
            min-height: 50%;
            border: 2px solid green;
        }
        .mybutton{
            text-decoration: none;
            margin: 10px;
            padding: 10px;
            border: 2px solid blue;
            display: inline-block;
            background: #f0f0f0;
            color: #000;
        }
        .mybutton:hover{
            background: #ddd;
        }
        .form{
            text-align: center;
            padding: 20px;
        }
        .menu{
            width:95%;
            height:fit-content;
            min-height: 100px;
            border: 2px solid black;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:flex-start;
        }
        .menu_bar{
            width: 70%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
            border: 2px solid green;
            margin-right: 15px;
            padding: 20px;
        }
        .menu_with_image{
            width:90%;
            border: 4px solid blue;
            display:flex;
            gap: 20px;
            padding: 10px;
        }
        .menu_with_image img{
            max-width: 100px;
            height: auto;
        }
        .menu_with_button{
            border: 2px solid blue;
            height:30%;
            width:70%;
            margin:20px;
            padding:30px;
        }
        .background{
            background-image:url("https://abrakadabra.fun/uploads/posts/2022-03/1646801364_2-abrakadabra-fun-p-oboi-linuks-na-rabochii-stol-2.png");
            background-size: cover;
        }
        .alert-success{
            background: #d4edda;
            color: #155724;
            padding: 10px;
            margin: 10px;
            border-radius: 5px;
            text-align: center;
        }
        .alert-error{
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin: 10px;
            border-radius: 5px;
            text-align: center;
        }
        label{
            display: block;
            margin: 10px 0;
            cursor: pointer;
        }
        input[type="checkbox"]{
            margin-left: 10px;
        }
    </style>
</head>
<body class="background">
    <div class="container">
        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif
        
        @if(session('error'))
            <div class="alert-error">{{ session('error') }}</div>
        @endif
        
        <div class="header">
            <h1 style="text-align:center;">Анкета любителей GNU/LINUX</h1>
            <br>
        </div>
        
        <div class="wrap">
            <div class="menu_bar">
                <div class="menu_with_image">
                    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTZABTdWERQzNBXzB5Tr4LHCjnoIKdpeW_1-Q&s" alt="hat">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/13/Arch_Linux_%22Crystal%22_icon.svg/250px-Arch_Linux_%22Crystal%22_icon.svg.png" width="300" height="300" alt="arch">
                </div>
                <div class="menu_with_button">
                    <a class="mybutton" href="{{ route('home') }}">На главную</a>
                    <a class="mybutton" href="{{ route('results') }}">Результаты</a>
                </div>
            </div>
            
            <div class="anketa">
                <h2>Какой дистрибутив вам больше нравится</h2>
                <form action="{{ route('vote') }}" method="POST">
                    @csrf
                    <label>Debian
                        <input type="checkbox" name="ptype[]" value="debian">
                    </label>
                    <label>Fedora
                        <input type="checkbox" name="ptype[]" value="Fedora">
                    </label>
                    <label>Arch
                        <input type="checkbox" name="ptype[]" value="Arch">
                    </label>
                    <label>Ubuntu
                        <input type="checkbox" name="ptype[]" value="Ubuntu">
                    </label>
                    <label>openSUSE
                        <input type="checkbox" name="ptype[]" value="openSUSE">
                    </label>
                    
                    @error('ptype')
                        <div style="color: red; margin: 10px 0;">{{ $message }}</div>
                    @enderror
                    
                    <br>
                    <button type="submit" class="mybutton">Проголосовать</button>
                </form>
            </div>
        </div>
        
        <div class="footer">
            <h1>HELLO FROM FOOTER</h1>
        </div>
    </div>
</body>
</html>