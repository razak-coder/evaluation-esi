import React from 'react';
import { Card, Row, Col } from 'react-bootstrap';

function Dashboard() {
  return (
    <div>
      <h2 className="mb-4">Tableau de bord</h2>
      <Row>
        <Col md={4}>
          <Card className="mb-3">
            <Card.Body>
              <Card.Title>Évaluations en attente</Card.Title>
              <Card.Text className="h2 text-primary">5</Card.Text>
            </Card.Body>
          </Card>
        </Col>
        <Col md={4}>
          <Card className="mb-3">
            <Card.Body>
              <Card.Title>Évaluations complétées</Card.Title>
              <Card.Text className="h2 text-success">12</Card.Text>
            </Card.Body>
          </Card>
        </Col>
        <Col md={4}>
          <Card className="mb-3">
            <Card.Body>
              <Card.Title>Note moyenne</Card.Title>
              <Card.Text className="h2 text-info">4.2/5</Card.Text>
            </Card.Body>
          </Card>
        </Col>
      </Row>
      <Row className="mt-4">
        <Col>
          <Card>
            <Card.Body>
              <Card.Title>Activité récente</Card.Title>
              <ul className="list-unstyled">
                <li className="mb-2">✓ Évaluation soumise pour le cours "Programmation Web"</li>
                <li className="mb-2">✓ Nouveau rapport statistique disponible</li>
                <li className="mb-2">✓ Mise à jour des critères d'évaluation</li>
              </ul>
            </Card.Body>
          </Card>
        </Col>
      </Row>
    </div>
  );
}

export default Dashboard; 