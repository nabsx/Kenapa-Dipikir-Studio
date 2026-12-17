<?php

namespace App\Enums;

enum AssetCategory: string
{
    case VoiceOver = 'voice_over';
    case BackgroundMusic = 'background_music';
    case SoundEffects = 'sound_effects';
    case CharacterImages = 'character_images';
    case SceneImages = 'scene_images';
    case AnimationClips = 'animation_clips';
    case Thumbnail = 'thumbnail';
    case FinalVideo = 'final_video';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VoiceOver => 'Voice Over',
            self::BackgroundMusic => 'Background Music',
            self::SoundEffects => 'Sound Effects',
            self::CharacterImages => 'Character Images',
            self::SceneImages => 'Scene Images',
            self::AnimationClips => 'Animation Clips',
            self::Thumbnail => 'Thumbnail',
            self::FinalVideo => 'Final Video',
            self::Other => 'Other',
        };
    }

    public function kind(): string
    {
        return match ($this) {
            self::VoiceOver, self::BackgroundMusic, self::SoundEffects => 'audio',
            self::CharacterImages, self::SceneImages, self::Thumbnail => 'image',
            self::AnimationClips, self::FinalVideo => 'video',
            self::Other => 'file',
        };
    }

    /** @return list<string> */
    public function extensions(): array
    {
        return match ($this) {
            self::VoiceOver, self::BackgroundMusic, self::SoundEffects => ['mp3', 'wav', 'm4a'],
            self::CharacterImages, self::SceneImages, self::Thumbnail => ['jpg', 'jpeg', 'png', 'webp'],
            self::AnimationClips => ['mp4', 'webm'],
            self::FinalVideo => ['mp4'],
            self::Other => ['pdf', 'txt'],
        };
    }

    public function maxMb(): int
    {
        return (int) config("kdp.uploads.{$this->kind()}_mb");
    }

    public function maxKb(): int
    {
        return $this->maxMb() * 1024;
    }
}
