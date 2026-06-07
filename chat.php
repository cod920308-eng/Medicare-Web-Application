<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with Us</title>
    <link rel="icon" href="favicon.png">
    <style>
        /* Your existing CSS remains the same */
        body {
            font-family: Roboto, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f5f5;
        }
        .chat-container {
            max-width: 450px;
            height: 600px;
            background: white;
            width: 100%;
            margin: 40px auto;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .chat-header {
            background: #0076ba;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 20px;
        }
        .chat-box {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
        }
        .msg {
            margin-bottom: 8px;
            max-width: 65%;
            padding: 8px 12px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.4;
        }
        .patient {
            background: #0076ba;
            color: white;
            margin-left: auto;
        }
        .doctor {
            background: #e1e1e1;
            align-self: flex-start;
        }
        .input-area form {
            display: flex;
            width: 100%;
        }
        .input {
            flex: 1;
            height: 40px;
            outline: none;
            padding: 0 10px;
            border: 1px solid #ddd;
        }
        .button {
            width: 80px;
            background: #0076ba;
            border: none;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }
        form {
            display: flex;
            border-top: 1px solid #ddd;
        }
        .chat {
            display: flex;
            justify-content: center; 
            align-items: center;     
            min-height: 100vh;       
            width: 100%;
        }
    </style>
</head>
<body>
<!-- Chat Widget -->
<div class="chat-widget">
    <button class="chat-toggle" id="chatToggle">
        <i class="fa-solid fa-comments"></i>
    </button>
    
    <div class="chat-container" id="chatContainer">
        <div class="chat-header">
            <h3>Chat with <span id="currentDoctorName">Our Doctor</span></h3>
            <button class="close-chat" id="closeChat">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
        
        <div class="chat-box" id="chatBox">
            <!-- Messages will appear here -->
        </div>
        
        <div class="chat-input-area">
            <form class="chat-input-form" id="chatForm">
                <input type="text" class="chat-input" id="chatInput" placeholder="Type your message..." required>
                <button type="submit" class="chat-send-btn">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // ======== Global Variables ========
    let currentDoctor = "";
    let chats = {};

    // ======== Get Doctor Name from URL ========
    function getDoctorFromURL() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('doctor');
    }

    // ======== Initialize Chat ========
    function initializeChat() {
        currentDoctor = getDoctorFromURL() || "Doctor";
        document.getElementById("doc-chat-name").innerText = currentDoctor;
        
        // Load chat history from localStorage
        loadChatHistory();
        updateChatBox();
    }

    // ======== Load Chat History ========
    function loadChatHistory() {
        const savedChats = localStorage.getItem(`chat_${currentDoctor}`);
        if (savedChats) {
            chats[currentDoctor] = JSON.parse(savedChats);
        } else {
            chats[currentDoctor] = [];
            // Add welcome message
            chats[currentDoctor].push({
                sender: "doctor", 
                text: `Hello! I'm Dr. ${currentDoctor}. How can I help you today?`
            });
        }
    }

    // ======== Save Chat History ========
    function saveChatHistory() {
        localStorage.setItem(`chat_${currentDoctor}`, JSON.stringify(chats[currentDoctor]));
    }

    // ======== Update Chat Box ========
    function updateChatBox() {
        let chatBox = document.getElementById("chatBox");
        chatBox.innerHTML = "";

        if(!currentDoctor || !chats[currentDoctor]) return;

        chats[currentDoctor].forEach(msg => {
            let msgDiv = document.createElement("div");
            msgDiv.className = "msg " + msg.sender;
            msgDiv.innerText = msg.text;
            chatBox.appendChild(msgDiv);
        });

        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // ======== Send Message ========
    function sendMessage(event) {
        event.preventDefault();
        let input = document.getElementById("messageInput");
        let msg = input.value.trim();
        
        if(msg === "" || !currentDoctor) return;

        // Add patient message
        chats[currentDoctor].push({sender: "patient", text: msg});
        saveChatHistory();
        updateChatBox();
        input.value = "";

        // Simulate doctor reply
        setTimeout(() => {
            let reply = `Thank you for your message. I am not available at the moment but I will reply as soon as possible!`;
            chats[currentDoctor].push({sender: "doctor", text: reply});
            saveChatHistory();
            updateChatBox();
        }, 1000);
    }

    // ======== Event Listeners ========
    document.getElementById('chatForm').addEventListener('submit', sendMessage);

    // Initialize when page loads
    window.addEventListener('DOMContentLoaded', initializeChat);
</script>
</body>
</html>