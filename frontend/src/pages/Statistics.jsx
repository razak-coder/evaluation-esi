import React, { useState, useEffect } from 'react';
import { Container, Row, Col, Card } from 'react-bootstrap';
import BarChart from '../components/statistics/BarChart';
import StatistiqueService from '../services/statistique.service';

const Statistics = () => {
  const [statistiques, setStatistiques] = useState({
    moyenneGenerale: 0,
    nombreEvaluations: 0,
    evaluationsParCritere: [],
  });

  const [chartData, setChartData] = useState({
    labels: [],
    datasets: [],
  });

  useEffect(() => {
    const fetchStatistiques = async () => {
      try {
        const data = await StatistiqueService.getStatistiquesGlobales();
        setStatistiques(data);

        // Préparation des données pour le graphique
        setChartData({
          labels: data.evaluationsParCritere.map(item => item.critere),
          datasets: [{
            label: 'Moyenne par critère',
            data: data.evaluationsParCritere.map(item => item.moyenne),
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1,
          }],
        });
      } catch (error) {
        console.error('Erreur lors de la récupération des statistiques:', error);
      }
    };

    fetchStatistiques();
  }, []);

  return (
    <Container>
      <h1 className="mb-4">Statistiques des évaluations</h1>

      <Row className="mb-4">
        <Col md={6}>
          <Card className="h-100">
            <Card.Body>
              <Card.Title>Moyenne générale</Card.Title>
              <h2 className="display-4 text-primary">{statistiques.moyenneGenerale.toFixed(2)}/5</h2>
            </Card.Body>
          </Card>
        </Col>
        <Col md={6}>
          <Card className="h-100">
            <Card.Body>
              <Card.Title>Nombre total d'évaluations</Card.Title>
              <h2 className="display-4 text-primary">{statistiques.nombreEvaluations}</h2>
            </Card.Body>
          </Card>
        </Col>
      </Row>

      <Row>
        <Col>
          <Card>
            <Card.Body>
              <Card.Title>Évaluation par critère</Card.Title>
              <div style={{ height: '400px' }}>
                <BarChart data={chartData} />
              </div>
            </Card.Body>
          </Card>
        </Col>
      </Row>
    </Container>
  );
};

export default Statistics; 