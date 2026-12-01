<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */

declare(strict_types=1);

namespace kim\present\personaskin;

use JsonException;
use pocketmine\entity\Skin;
use pocketmine\network\mcpe\convert\LegacySkinAdapter;
use pocketmine\network\mcpe\protocol\types\skin\SkinAnimation;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use WeakMap;

class PersonaSkinAdapter extends LegacySkinAdapter{

    /**
     * The original skin data of persona skins, keyed by the (placeholder) Skin created from it.
     * It is weak, so the data is released together with the Skin when the player leaves or changes skin.
     *
     * @var WeakMap<Skin, SkinData>
     */
    private WeakMap $personaSkinData;

    public function __construct(){
        $this->personaSkinData = new WeakMap();
    }

    public function fromSkinData(SkinData $data) : Skin{
        $skin = parent::fromSkinData($data);

        //The legacy adapter drops the cape of a classic skin that wears a persona cape, so keep the original data for it too
        if($data->isPersona() || $data->isPersonaCapeOnClassic()){
            $this->personaSkinData[$skin] = self::withValidAnimations($data);
        }
        return $skin;
    }

    /**
     * Returns the skin data without the animations that other clients fail to read.
     * An animated skin (such as animated wings) with a broken animation froze the clients that received it, see #12.
     */
    public static function withValidAnimations(SkinData $data) : SkinData{
        $animations = array_values(array_filter($data->getAnimations(), self::isValidAnimation(...)));
        if(count($animations) === count($data->getAnimations())){
            return $data;
        }

        return new SkinData(
            $data->getSkinId(),
            $data->getResourcePatch(),
            $data->getSkinImage(),
            $animations,
            $data->getCapeImage(),
            $data->getGeometryDataJson(),
            $data->getGeometryDataEngineVersion(),
            $data->getAnimationData(),
            $data->getCapeId(),
            $data->getFullSkinId(),
            $data->getArmSize(),
            $data->getSkinColor(),
            $data->getPersonaPieces(),
            $data->getPieceTintColors(),
            $data->getTrustedSkinFlag(),
            $data->isPremium(),
            $data->isPersona(),
            $data->isPersonaCapeOnClassic(),
            $data->isPrimaryUser(),
            $data->isOverride(),
            $data->getProfileHash()
        );
    }

    private static function isValidAnimation(SkinAnimation $animation) : bool{
        $frames = $animation->getFrames();
        return match($animation->getType()){
            SkinAnimation::TYPE_HEAD, SkinAnimation::TYPE_BODY_32, SkinAnimation::TYPE_BODY_64 => true,
            default => false
        } && is_finite($frames) && $frames >= 1 && $animation->getImage()->getData() !== "";
    }

    /** @throws JsonException */
    public function toSkinData(Skin $skin) : SkinData{
        return $this->personaSkinData[$skin] ?? parent::toSkinData($skin);
    }
}
