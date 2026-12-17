<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Comedy;
use App\Entity\Director;
use App\Entity\Subgenre;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $columbus = new Director('Крис Коламбус');
        $russell = new Director('Чак Рассел');
        $nakacheAndToledano = new Director('Оливье Накаш и Эрик Толедано');
        $family = new Subgenre('Семейная комедия');
        $fantasy = new Subgenre('Фантастическая комедия');
        $drama = new Subgenre('Комедийная драма');

        $manager->persist($columbus);
        $manager->persist($russell);
        $manager->persist($nakacheAndToledano);
        $manager->persist($family);
        $manager->persist($fantasy);
        $manager->persist($drama);

        $manager->persist(new Comedy(
            'Один дома',
            'Кевин остаётся дома один на Рождество и защищает дом от грабителей.',
            1990,
            103,
            8.5,
            $columbus,
            $family
        ));
        $manager->persist(new Comedy(
            'Маска',
            'Скромный банковский служащий находит маску, которая меняет его характер.',
            1994,
            101,
            8.0,
            $russell,
            $fantasy
        ));
        $manager->persist(new Comedy(
            '1+1',
            'Филипп нанимает Дрисса помощником, и они становятся друзьями.',
            2011,
            112,
            9.0,
            $nakacheAndToledano,
            $drama
        ));

        $manager->flush();
    }
}
