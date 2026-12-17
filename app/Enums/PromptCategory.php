<?php

namespace App\Enums;

enum PromptCategory: string
{
    case IdeaResearch = 'idea_research';
    case StoryDevelopment = 'story_development';
    case ScriptWriting = 'script_writing';
    case TtsGeneration = 'tts_generation';
    case CharacterGeneration = 'character_generation';
    case ImageGeneration = 'image_generation';
    case AnimationGeneration = 'animation_generation';
    case MotionGraphics = 'motion_graphics';
    case VideoEditing = 'video_editing';
    case QualityControl = 'quality_control';

    public function label(): string
    {
        return match ($this) {
            self::IdeaResearch => 'Idea Research',
            self::StoryDevelopment => 'Story Development',
            self::ScriptWriting => 'Script Writing',
            self::TtsGeneration => 'TTS Generation',
            self::CharacterGeneration => 'Character Generation',
            self::ImageGeneration => 'Image Generation',
            self::AnimationGeneration => 'Animation Generation',
            self::MotionGraphics => 'Motion Graphics',
            self::VideoEditing => 'Video Editing',
            self::QualityControl => 'Quality Control',
        };
    }
}
