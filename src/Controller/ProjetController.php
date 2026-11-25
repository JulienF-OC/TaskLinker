<?php

namespace App\Controller;

use App\Entity\Projet;
use App\Form\ProjetType;
use App\Repository\ProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProjetController extends AbstractController
{
    #[Route('/projet/nouveau', name: 'app_projet_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $projet = new Projet();
        $form = $this->createForm(ProjetType::class, $projet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($projet);
            $entityManager->flush();

            return $this->redirectToRoute('app_home');
        }

        return $this->render('projet/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/projet/{id}/modifier', name: 'app_projet_edit', requirements: ['id' => '\\d+'])]
    public function edit(
        int $id,
        Request $request,
        ProjetRepository $projetRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $projet = $projetRepository->find($id);

        if (!$projet || $projet->isArchive()) {
            throw $this->createNotFoundException('Projet introuvable.');
        }

        $form = $this->createForm(ProjetType::class, $projet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_home');
        }

        return $this->render('projet/edit.html.twig', [
            'projet' => $projet,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/projet/{id}/archiver', name: 'app_projet_archive', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function archive(
        int $id,
        Request $request,
        ProjetRepository $projetRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $projet = $projetRepository->find($id);

        if (!$projet || $projet->isArchive()) {
            throw $this->createNotFoundException('Projet introuvable.');
        }

        if (!$this->isCsrfTokenValid('archive_projet_' . $projet->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        $projet->setArchive(true);
        $entityManager->flush();

        $this->addFlash('success', 'Le projet a été archivé.');

        return $this->redirectToRoute('app_home');
    }

    #[Route('/projet/{id}', name: 'app_projet_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, ProjetRepository $projetRepository): Response
    {
        $projet = $projetRepository->find($id);

        if (!$projet || $projet->isArchive()) {
            throw $this->createNotFoundException('Projet introuvable.');
        }

        return $this->render('projet/show.html.twig', [
            'projet' => $projet,
        ]);
    }


}
