<?php

namespace App\DataFixtures;

use App\Entity\Employe;
use App\Entity\Projet;
use App\Entity\Tache;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Création des employés
        $natalie = new Employe();
        $natalie->setNom('Dillon');
        $natalie->setPrenom('Natalie');
        $natalie->setEmail('natalie@driblet.com');
        $natalie->setDateArrivee(new \DateTimeImmutable('2019-06-14'));
        $natalie->setStatut('CDI');
        $manager->persist($natalie);

        $demi = new Employe();
        $demi->setNom('Baker');
        $demi->setPrenom('Demi');
        $demi->setEmail('demi@driblet.com');
        $demi->setDateArrivee(new \DateTimeImmutable('2021-04-12'));
        $demi->setStatut('CDD');
        $manager->persist($demi);

        $marie = new Employe();
        $marie->setNom('Dupont');
        $marie->setPrenom('Marie');
        $marie->setEmail('marie@driblet.com');
        $marie->setDateArrivee(new \DateTimeImmutable('2022-09-05'));
        $marie->setStatut('Freelance');
        $manager->persist($marie);

        // Création du premier projet
        $projet1 = new Projet();
        $projet1->setNom('TaskLinker');
        $projet1->setArchive(false);
        $projet1->addEmploye($natalie);
        $projet1->addEmploye($demi);
        $manager->persist($projet1);

        // Création du deuxième projet
        $projet2 = new Projet();
        $projet2->setNom('Site vitrine Les Soeurs Marchand');
        $projet2->setArchive(false);
        $projet2->addEmploye($marie);
        $manager->persist($projet2);

        // Tâche 1 : To Do
        $tache1 = new Tache();
        $tache1->setTitre("Gestion des droits d'accès");
        $tache1->setDescription("Un employé ne peut accéder qu'à ses projets");
        $tache1->setDeadline(new \DateTimeImmutable('2023-09-22'));
        $tache1->setStatut('To Do');
        $tache1->setProjet($projet1);
        $manager->persist($tache1);

        // Tâche 2 : Doing
        $tache2 = new Tache();
        $tache2->setTitre('Développement de la page employé');
        $tache2->setDescription('Création de la page de gestion des employés');
        $tache2->setDeadline(new \DateTimeImmutable('2023-09-14'));
        $tache2->setStatut('Doing');
        $tache2->setProjet($projet1);
        $tache2->setEmploye($demi);
        $manager->persist($tache2);

        // Tâche 3 : Done
        $tache3 = new Tache();
        $tache3->setTitre('Développement de la structure globale');
        $tache3->setDescription('Intégrer les maquettes');
        $tache3->setDeadline(new \DateTimeImmutable('2023-09-03'));
        $tache3->setStatut('Done');
        $tache3->setProjet($projet1);
        $tache3->setEmploye($demi);
        $manager->persist($tache3);

        // Tâche 4 : Done
        $tache4 = new Tache();
        $tache4->setTitre('Développement de la page projet');
        $tache4->setDescription('Création de la page projet et gestion des tâches');
        $tache4->setStatut('Done');
        $tache4->setProjet($projet1);
        $tache4->setEmploye($natalie);
        $manager->persist($tache4);

        // Enregistrement dans la base de données
        $manager->flush();
    }
}
