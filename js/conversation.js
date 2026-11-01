/* conversation.js - show the newest messages by scrolling the thread to the bottom */
document.addEventListener('DOMContentLoaded', function () {
    var thread = document.getElementById('thread');
    if (thread) { thread.scrollTop = thread.scrollHeight; }
});