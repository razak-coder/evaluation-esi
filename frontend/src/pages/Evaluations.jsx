import React, { useState, useEffect } from 'react';
import { Card, Button, Table, Alert, Spinner, Modal } from 'react-bootstrap';
import EvaluationService from '../services/evaluation.service';
import EvaluationForm from '../components/EvaluationForm';

function Evaluations() {
  const [evaluations, setEvaluations] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showModal, setShowModal] = useState(false);

  useEffect(() => {
    loadEvaluations();
  }, []);

  const loadEvaluations = async () => {
    try {
      setLoading(true);
      setError('');
      const data = await EvaluationService.getEvaluationsSoumises();
      setEvaluations(data);
    } catch (err) {
      setError(err.message || 'Erreur lors du chargement des évaluations');
    } finally {
      setLoading(false);
    }
  };

  const handleOpenModal = () => setShowModal(true);
  const handleCloseModal = () => setShowModal(false);
  const handleSuccess = () => {
    setShowModal(false);
    loadEvaluations();
  };

  if (loading) {
    return (
      <div className="text-center mt-5">
        <Spinner animation="border" role="status">
          <span className="visually-hidden">Chargement...</span>
        </Spinner>
      </div>
    );
  }

  return (
    <div>
      <div className="d-flex justify-content-between align-items-center mb-3">
        <h2>Mes évaluations</h2>
        <Button variant="primary" onClick={handleOpenModal}>Nouvelle évaluation</Button>
      </div>

      {error && <Alert variant="danger">{error}</Alert>}

      <Card>
        <Card.Body>
          <Table striped bordered hover>
            <thead>
              <tr>
                <th>#</th>
                <th>Matière</th>
                <th>Enseignant</th>
                <th>Note</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {evaluations.map((evalItem) => (
                <tr key={evalItem.id}>
                  <td>{evalItem.id}</td>
                  <td>{evalItem.matiere?.nom || '-'}</td>
                  <td>{evalItem.enseignant?.nom || '-'}</td>
                  <td>{evalItem.note_globale}</td>
                  <td>{evalItem.is_submitted ? 'Soumise' : 'En attente'}</td>
                  <td>
                    <Button variant="info" size="sm" className="me-2">
                      Voir
                    </Button>
                    {!evalItem.is_submitted && (
                      <Button variant="warning" size="sm">
                        Modifier
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </Table>
          {evaluations.length === 0 && (
            <div className="text-center p-3">
              Aucune évaluation trouvée
            </div>
          )}
        </Card.Body>
      </Card>

      <Modal show={showModal} onHide={handleCloseModal} size="lg" backdrop="static">
        <Modal.Header closeButton>
          <Modal.Title>Nouvelle évaluation</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <EvaluationForm onSuccess={handleSuccess} onCancel={handleCloseModal} />
        </Modal.Body>
      </Modal>
    </div>
  );
}

export default Evaluations; 