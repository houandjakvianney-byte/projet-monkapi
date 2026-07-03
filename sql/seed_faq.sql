

USE monkapi_db;

INSERT INTO faq (categorie, question, reponse, ordre) VALUES
('Compte', 'Comment créer un compte MonKapi ?', 'Téléchargez l\'application MonKapi User depuis le Play Store ou l\'App Store, puis suivez les étapes d\'inscription avec votre numéro de téléphone.', 1),
('Compte', 'J\'ai oublié mon mot de passe, que faire ?', 'Sur l\'écran de connexion, appuyez sur « Mot de passe oublié » et suivez les instructions envoyées par SMS.', 2),
('Compte', 'Comment supprimer mon compte ?', 'Rendez-vous dans Paramètres > Compte > Supprimer mon compte. Cette action est définitive.', 3),

('Paiement', 'Quels moyens de paiement sont acceptés ?', 'MonKapi accepte le paiement en espèces, par mobile money (selon votre opérateur) et par carte bancaire.', 1),
('Paiement', 'Comment ajouter une carte bancaire ?', 'Allez dans Paramètres > Moyens de paiement > Ajouter une carte, puis renseignez vos informations.', 2),
('Paiement', 'Que faire si un paiement a échoué ?', 'Vérifiez votre solde et votre connexion internet, puis réessayez. Si le problème persiste, contactez le support.', 3),

('Transport', 'Comment commander une course ?', 'Depuis l\'écran d\'accueil, indiquez votre destination, choisissez le type de véhicule et confirmez la commande.', 1),
('Transport', 'Comment annuler une course ?', 'Appuyez sur « Annuler la course » dans l\'écran de suivi. Des frais peuvent s\'appliquer selon le délai.', 2),
('Transport', 'Comment contacter mon chauffeur ?', 'Une fois la course confirmée, utilisez le bouton d\'appel ou de message intégré dans l\'application.', 3),

('Livraison', 'Comment suivre ma livraison ?', 'Depuis l\'onglet « Mes commandes », vous pouvez suivre la position du livreur en temps réel.', 1),
('Livraison', 'Que faire si ma commande est en retard ?', 'Contactez le livreur via l\'application ou le support si le retard dépasse 30 minutes.', 2),

('Marchand', 'Comment devenir marchand partenaire ?', 'Téléchargez l\'application MonKapi Marchand et complétez le formulaire d\'inscription avec vos documents professionnels.', 1),
('Marchand', 'Comment gérer mon catalogue produits ?', 'Depuis l\'application Marchand, rendez-vous dans la section « Mes produits » pour ajouter, modifier ou retirer des articles.', 2),

('Chauffeur', 'Comment devenir chauffeur partenaire ?', 'Téléchargez l\'application MonKapi Driver et suivez le processus d\'inscription avec vos documents (permis, assurance, etc.).', 1),
('Chauffeur', 'Comment sont calculés mes gains ?', 'Vos gains sont calculés par course selon la distance, la durée et la demande, consultables dans l\'onglet « Mes revenus »., 2);
