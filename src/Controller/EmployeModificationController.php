<?php

namespace App\Controller;

use App\Form\EmployeType;
use App\Repository\EmployeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EmployeModificationController extends AbstractController
{
    #[Route('/employes/{id}/modifier', name: 'app_employe_edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EmployeRepository $employeRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $employe = $employeRepository->find($id);

        if ($employe === null) {
            throw $this->createNotFoundException('Employé introuvable.');
        }

        $form = $this->createForm(EmployeType::class, $employe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // L'employé existe déjà en base : aucun persist() n'est nécessaire.
            $entityManager->flush();
            $this->addFlash('success', 'Les informations de l’employé ont été modifiées.');

            return $this->redirectToRoute('app_employe_index');
        }

        return $this->render('employe/edit.html.twig', [
            'form' => $form->createView(),
            'employe' => $employe,
        ]);
    }
}
