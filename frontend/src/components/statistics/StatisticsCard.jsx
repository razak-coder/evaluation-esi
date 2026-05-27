import React from 'react';
import { Card, Typography } from '@mui/material';

const StatisticsCard = ({ title, value, description, icon }) => {
  return (
    <Card sx={{ p: 2, height: '100%' }}>
      <div className="d-flex align-items-center mb-2">
        {icon && <div className="me-2">{icon}</div>}
        <Typography variant="h6" component="div">
          {title}
        </Typography>
      </div>
      <Typography variant="h4" component="div" className="mb-2">
        {value}
      </Typography>
      {description && (
        <Typography variant="body2" color="text.secondary">
          {description}
        </Typography>
      )}
    </Card>
  );
};

export default StatisticsCard; 