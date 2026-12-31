<?php

namespace App\Support\Chatbot;

use RuntimeException;

/** The AI provider could not give a reply (bad key or model, no credit, outage, refusal). */
class ChatbotException extends RuntimeException {}
